<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\AnnouncerTypes;

use Event;
use Validator;
use Initbiz\CumulusCore\Classes\FeatureManager;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusAnnouncements\Contracts\AnnouncerType;
use Initbiz\CumulusAnnouncements\Classes\AnnouncerTypeBase;

class PaymentFailedWithFeature extends AnnouncerTypeBase implements AnnouncerType
{
    public $code = 'payment-failed-with-feature';
    public $label = 'initbiz.cumulusroles::lang.payment_failed_with_feature.label';
    public $category = 'initbiz.cumulusroles::lang.announcers.with_features_filter_category_label';

    public function additionalFields()
    {
        return [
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
            'features' => 'required|array',
        ];

        $validator = Validator::make($additionalData, $rules);
        if ($validator->fails()) {
            return;
        }

        Event::listen('initbiz.cumulussubscriptions.paymentFailed', function ($cluster) use ($announcer) {
            $additionalData = $announcer->additional_data;

            $cluster->loadMissing(['subscription', 'plan', 'users']);

            $announcement = Announcement::ofAnnouncer($announcer);
            $announcement->receiver = 'clusters-with-feature-filter';
            $announcement->features = $additionalData['features'];

            $deferredBindingKey = \Str::password(32, true, false, false);
            $announcement->clusters()->add($cluster, $deferredBindingKey);
            $announcement->save(null, $deferredBindingKey);
        });
    }

    public function getFeaturesOptions()
    {
        return FeatureManager::instance()->getFeaturesOptions();
    }
}
