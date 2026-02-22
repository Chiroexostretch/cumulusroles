<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\AnnouncerTypes;

use Event;
use Validator;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Classes\FeatureManager;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusSubscriptions\Models\Subscription;
use Initbiz\CumulusAnnouncements\Contracts\AnnouncerType;
use Initbiz\CumulusAnnouncements\Classes\AnnouncerTypeBase;

class SubscriptionStartedWithFeature extends AnnouncerTypeBase implements AnnouncerType
{
    public $code = 'subscription-started-with-feature';
    public $label = 'initbiz.cumulusroles::lang.subscription_started_with_feature.label';
    public $category = 'initbiz.cumulusroles::lang.announcers.with_features_filter_category_label';

    public function additionalFields()
    {
        return [
            'started_days_ago' => [
                'type' => 'number',
                'label' => 'initbiz.cumulusroles::lang.subscription_started_with_feature.started_days_ago',
                'default' => 14,
            ],
            'plans' => [
                'type' => 'checkboxlist',
                'label' => 'initbiz.cumulusroles::lang.subscription_started_with_feature.plans',
            ],
            'features' => [
                'type' => 'checkboxlist',
                'label' => 'initbiz.cumulusroles::lang.subscription_started_with_feature.features',
                'commentAbove' => 'initbiz.cumulusroles::lang.subscription_started_with_feature.features_comment',
            ]
        ];
    }

    public function handle($announcer)
    {
        $additionalData = $announcer->additional_data;

        if (empty($additionalData)) {
            return;
        }

        $rules = [
            'started_days_ago' => 'required|int',
            'plans' => 'required|array',
            'features' => 'required|array',
        ];

        $validator = Validator::make($additionalData, $rules);
        if ($validator->fails()) {
            return;
        }

        Event::listen('initbiz.cumulussubscriptions.findStartedSubscriptions', function () use ($announcer) {
            $additionalData = $announcer->additional_data;

            $recentlyStartedSubscriptions = Subscription::with(['cluster.plan'])
                ->active()
                ->startedExactlyDaysAgo($additionalData['started_days_ago'])
                ->get();

            if ($recentlyStartedSubscriptions->isEmpty()) {
                return;
            }

            $deferredBindingKey = \Str::password(32, true, false, false);

            $announcement = Announcement::ofAnnouncer($announcer);
            $announcement->receiver = 'clusters-with-feature-filter';
            $announcement->features = $additionalData['features'];

            foreach ($recentlyStartedSubscriptions as $subscription) {
                $cluster = $subscription->cluster;
                $cluster->setRelation('subscription', $subscription);
                if (in_array($cluster->plan->id, $additionalData['plans'], true)) {
                    $announcement->clusters()->add($cluster, $deferredBindingKey);
                }
            }

            if (empty($announcement->clusters)) {
                return;
            }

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
