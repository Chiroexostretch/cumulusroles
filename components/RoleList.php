<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Components;

use Lang;
use Flash;
use Redirect;
use Cms\Classes\ComponentBase;
use Initbiz\CumulusCore\Classes\Helpers;
use October\Rain\Exception\AjaxException;
use Initbiz\CumulusRoles\Models\ClusterRole;
use Initbiz\CumulusCore\Classes\FeatureManager;

class RoleList extends ComponentBase
{
    public $roles;

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.role_list.name',
            'description' => 'initbiz.cumulusroles::lang.components.role_list.description'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.list_cluster_roles')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.cannot_list_roles'), 1);
        }

        $this->roles = $cluster->roles()->get();
    }

    public function onRefreshUpdatePartial()
    {
        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.change_cluster_roles')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.cannot_update_role'), 1);
        }

        $roleId = post('role_id');
        $roleIds = $cluster->roles()->get()->pluck('id')->toArray();
        // You cannot edit roles that are not in the current cluster
        if (!in_array($roleId, $roleIds, true)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.cannot_update_role'), 1);
        }

        $role = ClusterRole::where('id', $roleId)->first();

        $partialId = post('partial_id', 'update-role-form-fields');

        $allFeatures = FeatureManager::instance()->getFeatures();
        $features = array_intersect_key($allFeatures, array_flip($cluster->features));

        return [
            '#' . $partialId => $this->renderPartial('@role_form_fields', [
                'cluster' => $cluster,
                'role' => $role,
                'features' => $features,
            ])
        ];
    }

    public function onRemoveRole()
    {
        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.remove_cluster_roles')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.removing_failed'), 1);
        }

        $roleId = post('role_id');

        $roleIds = $cluster->roles()->get()->pluck('id')->toArray();

        // You cannot remove roles that are not in the current cluster
        if (!in_array($roleId, $roleIds, true)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.removing_failed'));
        }

        $usersCount = ClusterRole::find($roleId)->users()->count();

        // You cannot delete roles that belong to users
        if ($usersCount > 0) {
            Flash::error(Lang::get('initbiz.cumulusroles::lang.flash.users_belong'));
            return Redirect::refresh();
        }

        $role = ClusterRole::find($roleId);
        $role->delete();

        //TODO: switch user that are currently having this role to a different
        //TODO: role - probably specified on removal

        Flash::success(Lang::get('initbiz.cumulusroles::lang.flash.saving_succeed'));
        return Redirect::refresh();
    }
}
