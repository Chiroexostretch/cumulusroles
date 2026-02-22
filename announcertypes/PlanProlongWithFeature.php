<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\AnnouncerTypes;

use Event;
use Validator;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Classes\FeatureManager;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusAnnouncements\Contracts\AnnouncerType;
use Initbiz\CumulusAnnouncements\Classes\AnnouncerTypeBase;

class PlanProlongWithFeature extends AnnouncerTypeBase implements AnnouncerType
{
    public $code = 'plan-prolong-with-feature';
    public $label = 'initbiz.cumulusroles::lang.plan_prolong_with_feature.label';
    public $category = 'initbiz.cumulusroles::lang.announcers.with_features_filter_category_label';

    public function additionalFields()
    {
        return [
            'plans' => [
                'type' => 'checkboxlist',
                'label' => 'initbiz.cumulussubscriptions::lang.announcers.plans',
            ],
            'features' => [
                'type' => 'checkboxlist',
                'label' => 'initbiz.cumulusroles::lang.subscription_ending_with_feature.features',
                'commentAbove' => 'initbiz.cumulusroles::lang.subscription_ending_with_feature.features_comment',
            ],
        ];
    }

    public function handle($announcer)
    {
        $additionalData = $announcer->additional_data;

        if (empty($additionalData)) {
            return;
        }

        $rules = [
            'plans' => 'required|array',
        ];

        $validator = Validator::make($additionalData, $rules);
        if ($validator->fails()) {
            return;
        }

        Event::listen('initbiz.cumulussubscriptions.prolongSubscription', function ($subscription) use ($announcer) {
            $plan = $subscription->plan;
            $additionalData = $announcer->additional_data;

            if (!in_array($plan->id, $additionalData['plans'], true)) {
                return;
            }

            $cluster = $subscription->cluster;
            $cluster->loadMissing(['subscription', 'plan']);

            $announcement = Announcement::ofAnnouncer($announcer);
            $announcement->receiver = 'clusters-with-feature-filter';
            $announcement->features = $additionalData['features'];

            $deferredBindingKey = \Str::password(32, true, false, false);
            $announcement->clusters()->add($cluster, $deferredBindingKey);
            $announcement->save(null, $deferredBindingKey);
        });
    }

    public function getPlansOptions()
    {
        return Plan::all()->pluck('name', 'id');
    }

    public function getFeaturesOptions()
    {
        return FeatureManager::instance()->getFeaturesOptions();
    }
}
