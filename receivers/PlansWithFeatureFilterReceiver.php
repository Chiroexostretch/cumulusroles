<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Receivers;

use Initbiz\CumulusCore\Models\Plan;
use October\Rain\Support\Collection;
use Initbiz\CumulusAnnouncements\Contracts\Receiver;
use Initbiz\CumulusAnnouncements\Models\Announcement;

class PlansWithFeatureFilterReceiver implements Receiver
{
    public function getCode(): string
    {
        return 'plans-with-feature-filter';
    }

    public function getBackendFormFields(): array
    {
        return [
            'plans' => [
                "label" => "initbiz.cumulusannouncements::lang.fields.plans",
                "type" => "relation",
            ],
            'features' => [
                "label" => "initbiz.cumulusannouncements::lang.fields.features",
                "type" => "checkboxlist",
            ],
        ];
    }

    public function getLabel(): string
    {
        return 'initbiz.cumulusroles::lang.plans_with_feature_filter_receiver.label';
    }

    public function getUsers(Announcement $announcement): Collection
    {
        $users = collect();

        $plansIds = $announcement->plans->pluck('id')->toArray();
        $plans = Plan::with(['clusters.users', 'clusters.subscription'])->whereIn('id', $plansIds)->get();
        foreach ($plans as $plan) {
            foreach ($plan->clusters as $cluster) {
                $cluster->setRelation('plan', $plan);
                foreach ($cluster->users as $user) {
                    $user->setRelation('clusters', collect([$cluster]));
                    if ($cluster->userCanEnterAnyFeature($announcement->features, $user)) {
                        $users->push($user);
                    }
                }
            }
        }

        $users = $users->unique();

        return $users;
    }
}
