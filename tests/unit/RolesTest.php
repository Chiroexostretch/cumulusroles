<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Tests\Unit;

use RainLab\User\Models\User;
use RainLab\User\Facades\Auth;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\InitDry\Classes\Helpers;
use RainLab\User\Classes\AuthManager;
use Illuminate\Support\Facades\Storage;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusRoles\Models\Settings;
use Initbiz\CumulusRoles\Models\ClusterRole;
use Initbiz\InitDry\Tests\Classes\FullPluginTestCase;

class RolesTest extends FullPluginTestCase
{
    protected $user;

    public function setUp(): void
    {
        parent::setUp();

        app()->bind('user.auth', function () {
            return AuthManager::instance();
        });

        $manager = AuthManager::instance();
        $manager->logout();

        $this->user = new User();
        $this->user->name = 'Test';
        $this->user->surname = 'User';
        $this->user->email = 'test@init.biz';
        $this->user->password = 'test12345!';
        $this->user->password_confirmation = 'test12345!';
        $this->user->is_activated = 1;
        $this->user->save();

        $manager->login($this->user);
        Storage::fake();
    }

    public function testCanEnterFeature()
    {
        $cluster = new Cluster();
        $cluster->name = 'Company';
        $cluster->slug = 'company';
        $cluster->save();

        $cluster->users()->add($this->user);
        $this->assertEquals(ClusterRole::ADMIN, $this->user->roleForCluster($cluster));

        $plan = new Plan();
        $plan->name = 'test plan';
        $plan->slug = 'test-plan';
        $plan->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $plan->save();

        $cluster->plan()->add($plan);

        $this->assertTrue($cluster->canEnterFeature('initbiz.cumulusroles.basic.feature'));
        $this->assertTrue($cluster->canEnterFeature('initbiz.cumulusroles.advanced.feature'));

        $adminRole = new ClusterRole();
        $adminRole->name = 'Admin role';
        $adminRole->code = 'admin-role';
        $adminRole->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $adminRole->save();

        $adminRole->clusters()->add($cluster);
        $adminRole->save();

        $cluster->setUserRole($this->user, $adminRole);

        $this->user = User::first();
        $this->assertEquals('admin-role', $this->user->roleForCluster($cluster)->code);

        $this->assertTrue($cluster->canEnterFeature('initbiz.cumulusroles.basic.feature'));
        $this->assertTrue($cluster->canEnterFeature('initbiz.cumulusroles.advanced.feature'));

        $userRole = new ClusterRole();
        $userRole->name = 'User role';
        $userRole->code = 'user-role';
        $userRole->features = [
            'initbiz.cumulusroles.basic.feature',
        ];
        $userRole->save();

        $userRole->clusters()->add($cluster);
        $userRole->save();

        $cluster->setUserRole($this->user, $userRole);

        $user = User::first();
        Auth::setUser($user);
        $user = Helpers::getUser();
        $this->assertEquals('user-role', $user->roleForCluster($cluster)->code);

        $cluster = Cluster::first();
        $this->assertTrue($cluster->canEnterFeature('initbiz.cumulusroles.basic.feature'));
        $this->assertFalse($cluster->canEnterFeature('initbiz.cumulusroles.advanced.feature'));

        $this->assertTrue($cluster->canEnterFeature('initbiz.cumulusroles.basic.*'));
        $this->assertTrue($cluster->canEnterFeature('initbiz.cumulusroles.*'));
    }

    public function testRoleForCluster()
    {
        $firstCluster = new Cluster();
        $firstCluster->name = 'First Company';
        $firstCluster->slug = 'first-company';
        $firstCluster->save();

        $secondCluster = new Cluster();
        $secondCluster->name = 'Second Company';
        $secondCluster->slug = 'second-company';
        $secondCluster->save();

        $userRole = new ClusterRole();
        $userRole->name = 'User role';
        $userRole->code = 'user-role';
        $userRole->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $userRole->save();
        $this->assertNull($this->user->roleForCluster($firstCluster));

        $firstCluster->users()->add($this->user, ['role_id' => $userRole->id]);
        $secondCluster->users()->add($this->user);

        $this->user = User::first();
        $this->assertEquals($userRole->code, $this->user->roleForCluster($firstCluster)->code);
        $this->assertEquals(ClusterRole::ADMIN, $this->user->roleForCluster($secondCluster));
    }

    public function testUserRole()
    {
        $firstCluster = new Cluster();
        $firstCluster->name = 'First Company';
        $firstCluster->slug = 'first-company';
        $firstCluster->save();

        $secondCluster = new Cluster();
        $secondCluster->name = 'Second Company';
        $secondCluster->slug = 'second-company';
        $secondCluster->save();

        $userRole = new ClusterRole();
        $userRole->name = 'User role';
        $userRole->code = 'user-role';
        $userRole->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $userRole->save();
        $this->assertNull($firstCluster->userRole($this->user));

        $firstCluster->users()->add($this->user, ['role_id' => $userRole->id]);
        $secondCluster->users()->add($this->user);

        $this->user = User::first();
        $this->assertEquals($userRole->code, $firstCluster->userRole($this->user)->code);
        $this->assertEquals(ClusterRole::ADMIN, $secondCluster->userRole($this->user));
    }

    public function testListRoles()
    {
        \Event::fake();
        $firstCluster = new Cluster();
        $firstCluster->name = 'First Company';
        $firstCluster->slug = 'first-company';
        $firstCluster->save();

        $userRole = new ClusterRole();
        $userRole->name = 'User role';
        $userRole->code = 'user-role';
        $userRole->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $userRole->save();

        $secondUserRole = new ClusterRole();
        $secondUserRole->name = 'User role';
        $secondUserRole->code = 'user-role';
        $secondUserRole->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $secondUserRole->save();

        $firstCluster = Cluster::first();
        $this->assertEquals(0, count($firstCluster->listRoles()));

        Settings::set('allow_admin', "1");
        $firstCluster = Cluster::first();
        $this->assertEquals(1, count($firstCluster->listRoles()));

        $userRole->clusters()->attach($firstCluster);
        $firstCluster = Cluster::first();
        $this->assertEquals(2, count($firstCluster->listRoles()));

        $firstCluster->roles()->attach($secondUserRole);

        $firstCluster = Cluster::first();
        $this->assertEquals(3, count($firstCluster->listRoles()));
    }

    public function testSetUserRole()
    {
        $firstCluster = new Cluster();
        $firstCluster->name = 'First Company';
        $firstCluster->slug = 'first-company';
        $firstCluster->save();

        $userRole = new ClusterRole();
        $userRole->name = 'User role';
        $userRole->code = 'user-role';
        $userRole->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $userRole->save();

        Settings::set('allow_admin', "1");
        $firstCluster->users()->attach($this->user);

        $this->assertEquals(ClusterRole::ADMIN, $this->user->roleForCluster($firstCluster));

        $firstCluster->setUserRole($this->user, ClusterRole::ADMIN);

        $this->assertEquals(ClusterRole::ADMIN, $this->user->roleForCluster($firstCluster));

        $firstCluster->setUserRole($this->user, $userRole);

        $this->user = User::first();
        $this->assertEquals($userRole->code, $this->user->roleForCluster($firstCluster)->code);
    }

    public function testGetClustersForRole()
    {
        $firstCluster = new Cluster();
        $firstCluster->name = 'First Company';
        $firstCluster->slug = 'first-company';
        $firstCluster->save();

        $userRole = new ClusterRole();
        $userRole->name = 'User role';
        $userRole->code = 'user-role';
        $userRole->features = [
            'initbiz.cumulusroles.basic.feature',
            'initbiz.cumulusroles.advanced.feature',
        ];
        $userRole->save();

        $firstCluster->setUserRole($this->user, $userRole);

        $clusters = $this->user->getClustersForRole($userRole);
        $this->assertEquals(1, $clusters->count());

        $secondCluster = new Cluster();
        $secondCluster->name = 'Second Company';
        $secondCluster->slug = 'second-company';
        $secondCluster->save();

        $secondCluster->setUserRole($this->user, $userRole);

        //Clusters for role have been stored in property for this it returns 1
        $clusters = $this->user->getClustersForRole($userRole);
        $this->assertEquals(1, $clusters->count());

        $this->user->clustersWithRoles = [];
        $clusters = $this->user->getClustersForRole($userRole);
        $this->assertEquals(2, $clusters->count());

        $clusters = $this->user->getClustersForRole(ClusterRole::ADMIN);
        $this->assertEquals(0, $clusters->count());
    }
}
