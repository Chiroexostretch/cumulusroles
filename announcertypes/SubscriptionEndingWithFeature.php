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

class SubscriptionEndingWithFeature extends AnnouncerTypeBase implements AnnouncerType
{
    public $code = 'subscription-ending-with-feature';
    public $label = 'initbiz.cumulusroles::lang.subscription_ending_with_feature.label';
    public $category = 'initbiz.cumulusroles::lang.announcers.with_features_filter_category_label';

    public function additionalFields()
    {
        return [
            'ending_in' => [
                'type' => 'number',
                'label' => 'initbiz.cumulusroles::lang.subscription_ending_with_feature.ending_in',
                'default' => 14,
            ],
            'plans' => [
                'type' => 'checkboxlist',
                'label' => 'initbiz.cumulusroles::lang.subscription_ending_with_feature.plans',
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
            'ending_in' => 'required|int',
            'plans' => 'required|array',
            'features' => 'required|array',
        ];

        $validator = Validator::make($additionalData, $rules);
        if ($validator->fails()) {
            return;
        }

        Event::listen('initbiz.cumulussubscriptions.findExpiringSubscriptions', function () use ($announcer) {
            $additionalData = $announcer->additional_data;

            $expiringSubscriptions = Subscription::with(['cluster.plan'])
                ->active()
                ->endingInExactly($additionalData['ending_in'])
                ->get();

            if ($expiringSubscriptions->isEmpty()) {
                return;
            }

            $announcement = Announcement::ofAnnouncer($announcer);
            $announcement->receiver = 'plans-with-feature-filter';
            $announcement->features = $additionalData['features'];

            $deferredBindingKey = \Str::password(32, true, false, false);
            foreach ($expiringSubscriptions as $subscription) {
                $cluster = $subscription->cluster;
                $cluster->setRelation('subscription', $subscription);
                if (in_array($cluster->plan->id, $additionalData['plans'], true)) {
                    $announcement->plans()->add($cluster->plan, $deferredBindingKey);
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
