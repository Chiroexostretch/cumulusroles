<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Classes;

use Lang;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusCore\Classes\FeatureManager;

class WidgetExtender
{
    public function relationExtendManageWidget($widget, $field, $model)
    {
        if (! $model instanceof Cluster || $field !== 'roles') {
            return;
        }

        $fields = $widget->fields;
        $fields['cluster_id']['default'] = $model->id;

        $featureOptions = FeatureManager::instance()->getFeaturesOptions();
        $options = [];
        foreach ($featureOptions as $featureCode => $featureOption) {
            if (in_array($featureCode, $model->features, true)) {
                $options[$featureCode] = $featureOption;
            }
        }
        $fields['features']['options'] = $options;

        $widget->fields = $fields;
    }

    public function relationExtendPivotWidget($widget, $field, $model)
    {
        if (! $model instanceof Cluster || $field !== 'users') {
            return;
        }

        if (!isset($widget->fields['pivot[role_id]'])) {
            return;
        }

        $roles = $model->roles()->get();
        $options = [
            '0' => Lang::get('initbiz.cumulusroles::lang.role.admin'),
        ];

        foreach ($roles as $role) {
            $options[$role->id] = $role->name;
        }

        $widget->fields['pivot[role_id]']['options'] = $options;
    }
}
