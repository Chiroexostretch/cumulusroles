<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Components;

use Db;
use Lang;
use Event;
use Flash;
use Redirect;
use Validator;
use AjaxException;
use RainLab\User\Models\User;
use Cms\Classes\ComponentBase;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\CumulusRoles\Models\Settings;
use Initbiz\CumulusRoles\Models\ClusterRole;
use October\Rain\Exception\ValidationException;

class UpdateUser extends ComponentBase
{
    /**
     * List of cluster's roles
     *
     * @var array
     */
    public $roles;

    /**
     * User to be updated
     *
     * @var User
     */
    public $user;

    /**
     * Attributes of the user to by updated by the component
     *
     * @var array
     */
    public $userAttributes = [];

    /**
     * Validation rules
     *
     * @var array
     */
    public $rules = [
        'role_id' => 'required',
    ];

    /**
     * Cluster relation name to fetch users by
     *
     * @var string
     */
    protected $relation = 'users';

    public function init()
    {
        $this->relation = $this->property('relation');
        $this->userAttributes = Settings::getUpdateUserAttributes();
    }

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.update_user.name',
            'description' => 'initbiz.cumulusroles::lang.components.update_user.description'
        ];
    }

    public function defineProperties()
    {
        return [
            'user_id' => [
                'title'       => 'initbiz.cumulusroles::lang.components.update_user.user_id',
                'description' => 'initbiz.cumulusroles::lang.components.update_user.user_id_desc',
                'type'        => 'string',
                'default'     => '{{ :id }}'
            ],
            'relation' => [
                'title'       => 'initbiz.cumulusroles::lang.components.update_user.relation',
                'description' => 'initbiz.cumulusroles::lang.components.update_user.relation_desc',
                'type'        => 'string',
                'default'     => 'users'
            ]
        ];
    }

    public function onRun()
    {
        $cluster = Helpers::getCluster();
        $this->roles = $cluster->listRoles();
        $this->user = User::where('id', $this->property('user_id'))->first();
    }

    public function onUpdate(?array $data = [])
    {
        if (empty($data)) {
            $data = post();
        }

        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.change_cluster_user')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.saving_failed'));
        }

        $userId = $data['user_id'] ?? $data['id'];

        if (empty($userId)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.saving_failed'));
        }

        $relation = $this->relation;
        $userIds = $cluster->$relation()->get()->pluck('id')->toArray();
        // You cannot manage users that are not in the current cluster
        if (!in_array($userId, $userIds, true)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.saving_failed'));
        }

        $validator = Validator::make($data, $this->rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $user = User::where('id', $userId)->first();

        if (Settings::get('allow_admin') === "1" && $data['role_id'] === ClusterRole::ADMIN) {
            $role = ClusterRole::ADMIN;
        } else {
            $role = ClusterRole::where('id', $data['role_id'])->first();
        }

        foreach ($this->userAttributes as $attribute) {
            $user->$attribute = $data[$attribute];
        }

        $this->saveUser($user, $cluster, $role);

        Flash::success(Lang::get('initbiz.cumulusroles::lang.flash.saving_succeed'));
        return Redirect::refresh();
    }

    protected function saveUser($user, $cluster, $role)
    {
        Db::transaction(function () use ($user, $cluster, $role) {
            $user->save();
            $cluster->setUserRole($user, $role);
            Event::fire('initbiz.cumulusroles.userUpdatedByAdmin', [$user, $cluster, $role]);
        });
    }
}
