<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Components;

use Lang;
use Flash;
use Redirect;
use AjaxException;
use Cms\Classes\ComponentBase;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\CumulusRoles\Models\ClusterRole;
use Initbiz\CumulusCore\Classes\FeatureManager;

class UpdateRole extends ComponentBase
{
    public $role;

    public $features;

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.update_role.name',
            'description' => 'initbiz.cumulusroles::lang.components.update_role.description'
        ];
    }

    public function defineProperties()
    {
        return [
            'role_id' => [
                'title'       => 'initbiz.cumulusroles::lang.components.update_role.role_id',
                'description' => 'initbiz.cumulusroles::lang.components.update_role.role_id_desc',
                'type'        => 'string',
                'default'     => '{{ :id }}'
            ]
        ];
    }

    public function onRun()
    {
        $this->role = ClusterRole::where('id', $this->property('role_id'))->first();
        $cluster = Helpers::getCluster();
        $allFeatures = FeatureManager::instance()->getFeatures();
        $this->features = array_intersect_key($allFeatures, array_flip($cluster->features));
    }

    public function onUpdate(?array $data = [])
    {
        if (empty($data)) {
            $data = post();
        }

        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.change_cluster_roles')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.saving_failed'));
        }

        $roleId = $data['role_id'] ?? $this->property('role_id');

        if (empty($roleId)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.saving_failed'));
        }

        $roleIds = $cluster->roles()->get()->pluck('id')->toArray();
        // You cannot manage roles that are not in the current cluster
        if (!in_array($roleId, $roleIds, true)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.saving_failed'));
        }

        $role = ClusterRole::where('id', $roleId)->first();

        $features = $this->getFeatures($data);
        $role->name = $data['name'];
        $role->features = $features;
        $role->save();

        Flash::success(Lang::get('initbiz.cumulusroles::lang.flash.saving_succeed'));
        return Redirect::refresh();
    }

    public function getFeatures(?array $data = [])
    {
        if (empty($data)) {
            $data = post();
        }

        $features = [];
        foreach ($data['features'] as $feature => $value) {
            $features[] = $feature;
        }
        return $features;
    }
}
