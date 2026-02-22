<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Components;

use Lang;
use Event;
use Redirect;
use RainLab\User\Models\User;
use Cms\Classes\ComponentBase;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\CumulusRoles\Models\Settings;
use October\Rain\Exception\AjaxException;

class UserList extends ComponentBase
{
    /**
     * List of users
     *
     * @var Collection of users
     */
    public $users;

    /**
     * Relation name to get from cluster
     *
     * @var string
     */
    protected $relation = 'users';

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.user_list.name',
            'description' => 'initbiz.cumulusroles::lang.components.user_list.description'
        ];
    }

    public function onRun()
    {
        $cluster = Helpers::getCluster();

        if ($cluster->canEnterFeature('initbiz.cumulusroles.list_cluster_users')) {
            $this->users = $this->getUsers();
        }
    }

    public function onRefreshUpdatePartial()
    {
        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.change_cluster_user')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.cannot_update_user'), 1);
        }

        $userId = post('user_id');
        $userIds = $this->getUsers()->pluck('id')->toArray();
        // You cannot edit users that are not in the current cluster
        if (!in_array($userId, $userIds, true)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.cannot_update_user'), 1);
        }

        $user = User::find($userId);

        $partialId = post('partial_id', 'update-user-form-fields');

        $roles = $cluster->listRoles();

        return [
            '#' . $partialId => $this->renderPartial('@user_form_fields', [
                'clusterUser' => $user,
                'cluster' => $cluster,
                'roles' => $cluster->listRoles(),
                'userAttributes' => Settings::getUpdateUserAttributes(),
            ])
        ];
    }

    public function onRemoveUser(?array $data = [])
    {
        if (empty($data)) {
            $data = post();
        }

        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.remove_cluster_user')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.removing_failed'));
        }

        $userId = $data['user_id'];

        $userIds = $this->getUsers()->pluck('id')->toArray();
        // You cannot remove users that are not in the current cluster
        if (!in_array($userId, $userIds, true)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.removing_failed'));
        }

        $user = User::where('id', $userId)->first();
        Event::fire('initbiz.cumulusroles.beforeUserRemoveFromCluster', [$user, $cluster]);
        $relation = $this->relation;
        $cluster->$relation()->detach($user->id);
        Event::fire('initbiz.cumulusroles.afterUserRemoveFromCluster', [$user, $cluster]);

        return Redirect::refresh();
    }

    /**
     * AJAX handler to filter the user by their's name
     *
     * @return string partial content to overwrite
     */
    public function onSearch()
    {
        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.list_cluster_users')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.cannot_list_users'), 1);
        }

        $query = $cluster->users()->excludeLoggedIn();

        if ($search = post('search')) {
            $query = $query->search($search);
        }

        $this->users = $query->get();

        $divId = '#' . $this->alias . '-userList';
        return [$divId => $this->renderPartial('@list', ['cluster' => $cluster])];
    }

    /**
     * Method to get the users to list - designed to be overwritten
     *
     * @return Collection
     */
    public function getUsers()
    {
        return $this->getUsersQuery()->get();
    }

    // Helpers

    protected function getUsersQuery()
    {
        $cluster = Helpers::getCluster();
        $relation = $this->relation;
        return $cluster->$relation()->excludeLoggedIn();
    }
}
