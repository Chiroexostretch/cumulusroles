<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Receivers;

use October\Rain\Support\Collection;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusAnnouncements\Contracts\Receiver;
use Initbiz\CumulusAnnouncements\Models\Announcement;

class ClustersWithFeatureFilterReceiver implements Receiver
{
    public function getCode(): string
    {
        return 'clusters-with-feature-filter';
    }

    public function getBackendFormFields(): array
    {
        return [
            'clusters' => [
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
        return 'initbiz.cumulusroles::lang.clusters_with_feature_filter_receiver.label';
    }

    public function getUsers(Announcement $announcement): Collection
    {
        $users = collect();
        $clustersIds = $announcement->clusters->pluck('id')->toArray();
        $clusters = Cluster::with(['plan', 'subscription', 'users'])->whereIn('id', $clustersIds)->get();

        foreach ($clusters as $cluster) {
            foreach ($cluster->users as $user) {
                $user->setRelation('clusters', collect([$cluster]));
                if ($cluster->userCanEnterAnyFeature($announcement->features, $user)) {
                    $users->push($user);
                }
            }
        }

        return $users->unique();
    }
}
