<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Components;

use Db;
use Event;
use Redirect;
use Validator;
use Cms\Classes\Page;
use RainLab\User\Models\User;
use Cms\Classes\ComponentBase;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusRoles\Models\Settings;
use Initbiz\CumulusRoles\Models\ClusterRole;
use October\Rain\Exception\ValidationException;
use Initbiz\CumulusRoles\Models\UserInvitationPivot;

class ActivateUser extends ComponentBase
{
    /**
     * Partial to be rendered by the component
     *
     * @var string
     */
    public $partial = 'set_password_form';

    /**
     * User which it concerns the component
     *
     * @var string
     */
    public $user;

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.activate_user.name',
            'description' => 'initbiz.cumulusroles::lang.components.activate_user.description'
        ];
    }

    public function defineProperties()
    {
        return [
            'paramCode' => [
                'title'       => 'initbiz.cumulusroles::lang.components.activate_user.code_param',
                'description' => 'initbiz.cumulusroles::lang.components.activate_user.code_param_desc',
                'type'        => 'string',
                'default'     => 'code'
            ],
            'redirectPage' => [
                'title' => 'initbiz.cumulusroles::lang.components.activate_user.redirect_page',
                'description' => 'initbiz.cumulusroles::lang.components.activate_user.redirect_page_desc',
                'type' => 'dropdown'
            ]
        ];
    }

    public function getRedirectPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {
        //TODO: Throttle attempts

        $invitation = UserInvitationPivot::getByCode($this->activationCode());

        if (!$invitation) {
            return Redirect::to('/404');
        }

        //TODO: support automatic activation based on the setting - here's the place
        $this->user = User::find($invitation->user_id);
        if ($this->user->is_activated) {
            $this->attachUserToCluster($invitation, $this->user);
            $this->partial = 'activated';
        }
    }

    // AJAX handlers

    /**
     * Used to confirm the user's account
     *
     * @return void
     */
    public function onSetPasswordAndActivate()
    {
        $rule = 'required|between:' . User::getMinPasswordLength() . ',255';

        $rules = [
            'password' => $rule,
            'password_confirmation' => $rule . 'same:password'
        ];

        $validation = Validator::make(post(), $rules);
        if ($validation->fails()) {
            throw new ValidationException($validation);
        }

        Db::transaction(function () {
            $invitation = UserInvitationPivot::getByCode($this->activationCode());
            $user = User::find($invitation->user_id);

            $user->password = post('password');
            $user->password_confirmation = post('password_confirmation');
            $user->is_activated = 1;
            $user->save();

            $this->attachUserToCluster($invitation, $user);
        });

        return Redirect::to($this->getRedirectPageUrl());
    }

    public function attachUserToCluster($invitation = null, $user = null, $cluster = null)
    {
        if (is_null($invitation)) {
            $invitation = UserInvitationPivot::getByCode($this->activationCode());
        }

        if (is_null($user)) {
            $user = User::find($invitation->user_id);
        }

        if (is_null($cluster)) {
            $cluster = Cluster::find($invitation->cluster_id);
        }

        Db::transaction(function () use ($invitation, $cluster, $user) {
            if (Settings::get('allow_admin') === "1" && is_null($invitation->role_id)) {
                $role = ClusterRole::ADMIN;
            } else {
                $role = ClusterRole::where('id', $invitation->role_id)->first();
            }

            if ($user->is_activated) {
                $cluster->setUserRole($user, $role);
                UserInvitationPivot::markAsActivated($invitation->code);
                Event::fire('initbiz.cumulusroles.userActivated', [$user, $cluster, $role]);
            }
        });
    }

    /**
     * Looks for the activation code from the URL parameter. If nothing
     * is found, the GET parameter 'activate' is used instead.
     * @return string
     */
    public function activationCode()
    {
        $routeParameter = $this->property('paramCode');

        if ($code = $this->param($routeParameter)) {
            return $code;
        }

        return get('activate');
    }

    public function getRedirectPageUrl()
    {
        return Page::url($this->property('redirectPage'));
    }
}
