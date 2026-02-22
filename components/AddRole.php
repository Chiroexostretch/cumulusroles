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

class AddRole extends ComponentBase
{
    public $features;

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.add_role.name',
            'description' => 'initbiz.cumulusroles::lang.components.add_role.description'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
        $cluster = Helpers::getCluster();
        $allFeatures = FeatureManager::instance()->getFeatures();
        $this->features = array_intersect_key($allFeatures, array_flip($cluster->features));
    }

    public function onSave()
    {
        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.add_cluster_roles')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.saving_failed'));
        }

        $features = $this->getFeatures();

        $role = new ClusterRole();
        $role->name = post('name');
        $role->features = $features;
        $role->save();

        $role->clusters()->add($cluster);
        $role->save();

        Flash::success(Lang::get('initbiz.cumulusroles::lang.flash.saving_succeed'));
        return Redirect::refresh();
    }

    /**
     * Get the list of features to add by the component
     *
     * @return array
     */
    protected function getFeatures()
    {
        $features = [];
        if (is_array(post('features'))) {
            foreach (post('features') as $feature => $value) {
                $features[] = $feature;
            }
        }

        return $features;
    }
}
