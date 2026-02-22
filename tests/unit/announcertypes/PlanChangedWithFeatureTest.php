<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Tests\AnnouncerTypes;

use Event;
use Storage;
use PluginTestCase;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusAnnouncements\Models\Announcer;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusSubscriptions\Models\Subscription;
use Initbiz\CumulusRoles\AnnouncerTypes\PlanChangedWithFeature;

class PlanChangedWithFeatureTest extends PluginTestCase
{
    public function testCreatesCorrectAnnouncementOnHandle()
    {
        Storage::fake();

        $cluster = new Cluster();
        $cluster->name = 'Company';
        $cluster->slug = 'company';
        $cluster->save();

        $plan = new Plan();
        $plan->name = 'Standard';
        $plan->slug = 'standard';
        $plan->is_expiring = false;
        $plan->expiring_count = 1;
        $plan->expiring_period = 'days';
        $plan->is_paid = false;
        $plan->save();

        $premiumPlan = new Plan();
        $premiumPlan->name = 'Premium';
        $premiumPlan->slug = 'premium';
        $premiumPlan->is_expiring = false;
        $premiumPlan->expiring_count = 1;
        $premiumPlan->expiring_period = 'days';
        $premiumPlan->is_paid = false;
        $premiumPlan->save();

        $cluster->plan()->add($plan);

        $subscription = Subscription::createShort($cluster, $plan);

        $announcerType = new PlanChangedWithFeature();

        $announcer = new Announcer();
        $announcer->title = 'Title';
        $announcer->content = 'Content';
        $announcer->type = $announcerType->getCode();
        $announcer->additional_data = [
            'plans_from' => [$plan->id],
            'plans_to' => [$premiumPlan->id],
            'features' => [
                'initbiz.cumulusroles.basic.feature',
                'initbiz.cumulusroles.advanced.feature',
            ],
        ];

        $announcer->save();

        // Register the announcer's listener
        $announcerType->handle($announcer);

        // Re-fetch the item now, when the listener is registered
        $subscription = Subscription::first();

        // Fire the event
        $subscription->overrideCurrentPlan($premiumPlan);

        $announcement = Announcement::with(['clusters'])->first();
        $this->assertEquals(1, Announcement::count());
        $this->assertEquals($announcer->title, $announcement->title);
        $this->assertEquals($announcer->content, $announcement->content);
        $this->assertEquals($announcer->additional_data['features'], $announcement->features);
        $this->assertEquals($cluster->id, $announcement->clusters->first()->id);
    }
}
