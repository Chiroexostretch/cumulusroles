<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Tests\Receivers;

use Storage;
use PluginTestCase;
use RainLab\User\Models\User;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusRoles\Models\ClusterRole;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusRoles\Receivers\ClustersWithFeatureFilterReceiver;

class ClustersWithFeatureFilterReceiverTest extends PluginTestCase
{
    public function testGetUsers()
    {
        Storage::fake('local');

        $sessionKey = "session-key";

        $admin = new User();
        $admin->email = 'admin@init.biz';
        $admin->name = 'John';
        $admin->username = 'admin@init.biz';
        $admin->surname = 'Demo';
        $admin->is_activated = "1";
        $admin->password = 'testtest';
        $admin->password_confirmation = 'testtest';
        $admin->save();

        $user = new User();
        $user->email = 'demo@init.biz';
        $user->name = 'John';
        $user->username = 'demo@init.biz';
        $user->surname = 'Demo';
        $user->is_activated = "1";
        $user->password = 'testtest';
        $user->password_confirmation = 'testtest';
        $user->save();

        $cluster = new Cluster();
        $cluster->name = 'Company';
        $cluster->slug = 'company';
        $cluster->save();

        $cluster->users()->add($user);
        $cluster->users()->add($admin);

        $plan = new Plan();
        $plan->name = 'test plan';
        $plan->slug = 'test-plan';
        $plan->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];

        $plan->save();
        $cluster->plan()->add($plan);
        // For testing purposes we need to do the same the other way around
        $plan->clusters()->add($cluster);

        $userRole = new ClusterRole();
        $userRole->name = 'User role';
        $userRole->code = 'user-role';
        $userRole->features = [
            'initbiz.cumulusroles.basic.feature',
        ];
        $userRole->save();

        $userRole->clusters()->add($cluster);
        $userRole->save();

        $cluster->setUserRole($user, $userRole);

        $receiver = new ClustersWithFeatureFilterReceiver();

        $announcement = new Announcement();
        $announcement->title = 'Announcement title';
        $announcement->content = 'Announcement content';
        $announcement->receiver = $receiver->getCode();
        $announcement->clusters()->add($cluster, $sessionKey);
        $announcement->sessionKey = $sessionKey;
        $announcement->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $announcement->save(null, $sessionKey);

        $this->assertCount(2, $receiver->getUsers($announcement));

        $announcement2 = new Announcement();
        $announcement2->title = 'Announcement title';
        $announcement2->content = 'Announcement content';
        $announcement2->receiver = $receiver->getCode();
        $announcement2->clusters()->add($cluster, $sessionKey);
        $announcement2->sessionKey = $sessionKey;
        $announcement2->features = [
            'initbiz.cumulusroles.advanced.feature',
        ];
        $announcement2->save(null, $sessionKey);

        $this->assertCount(1, $receiver->getUsers($announcement2));
    }
}
