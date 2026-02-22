<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Components;

use Db;
use Auth;
use Lang;
use Mail;
use Event;
use Flash;
use Redirect;
use Validator;
use RainLab\User\Models\User;
use Cms\Classes\ComponentBase;
use RainLab\User\Models\UserGroup;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\CumulusRoles\Models\Settings;
use October\Rain\Exception\AjaxException;
use Initbiz\CumulusRoles\Models\ClusterRole;
use October\Rain\Exception\ValidationException;
use Initbiz\CumulusCore\Models\AutoAssignSettings;
use Initbiz\CumulusRoles\Models\UserInvitationPivot;

class AddUser extends ComponentBase
{
    /**
     * Cluster's roles
     *
     * @var array
     */
    public $roles;

    public $data;

    /**
     * Attributes of the user to save
     *
     * @var array
     */
    public $userAttributes = [
        'name',
        'surname',
        'email',
        'password',
        'password_confirmation',
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public $rules = [
        'role_id' => 'required',
    ];

    /**
     * Custom parameters to be saved to pivot
     *
     * @var array
     */
    protected $pivotData = [];

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.add_user.name',
            'description' => 'initbiz.cumulusroles::lang.components.add_user.description'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
        $cluster = Helpers::getCluster();

        $this->roles = $cluster->listRoles();
    }

    public function onSave(?array $data = [])
    {
        if (empty($data)) {
            $data = post();
        }

        $this->add($data, $this->userAttributes, $this->rules, $this->getPivotData());

        return Redirect::refresh();
    }

    /**
     * Get list of parameters to be stored in pivot table
     *
     * @return array
     */
    public function getPivotData()
    {
        return $this->pivotData;
    }

    // TODO: refactor this crap
    public function add($data, $userAttributes, $rules, $pivotData)
    {
        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.add_cluster_user')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.saving_failed'));
        }

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        if (Settings::get('allow_admin') === "1" && $data['role_id'] === ClusterRole::ADMIN) {
            $role = ClusterRole::ADMIN;
        } else {
            $role = ClusterRole::where('id', $data['role_id'])->first();
        }

        $pivotData['role'] = $role;

        $user = $this->fetchUser($data, $userAttributes);

        Db::beginTransaction();

        try {
            $password = null;

            if (!$user) {
                $user = new User();
                foreach ($userAttributes as $attribute) {
                    $user->$attribute = $data[$attribute];
                }
                $password = $data['password'];
                if (empty($password)) {
                    $password = \Str::random(15) . '!1';
                    $user->password = $user->password_confirmation = $password;
                }
                $user->save();
            }

            if (AutoAssignSettings::get('enable_auto_assign_user_to_group')) {
                $group = UserGroup::where('code', AutoAssignSettings::get('group_to_auto_assign_user'))->first();
                if ($group) {
                    $user->groups()->syncWithoutDetaching([$group->id]);
                }
            }

            if (Settings::get('activate_mode') === Settings::ACTIVATE_AUTO) {
                $user->is_activated = true;
                $user->save();
                $cluster->setUserRole($user, $role);

                if ($password) {
                    $vars = [
                        'password' => $password,
                        'user' => $user,
                        'creator' => Auth::getUser(),
                    ];

                    $mailTemplate = Settings::get('password_email_template');

                    Mail::send($mailTemplate, $vars, function ($message) use ($user) {
                        $message->to($user->email, $user->full_name);
                        $message->subject(Lang::get('initbiz.cumulusroles::lang.mail.password_email_subject'));
                    });
                }
            }

            if (Settings::get('activate_mode') === Settings::ACTIVATE_USER) {
                UserInvitationPivot::createInvitation($cluster, $user, $pivotData);
            }

            Event::fire('initbiz.cumulusroles.userCreatedByAdmin', [$user, $cluster, $role]);
        } catch (\Throwable $th) {
            Db::rollBack();
            throw $th;
        }

        Db::commit();
        Flash::success(Lang::get('initbiz.cumulusroles::lang.flash.saving_succeed'));

        return $user;
    }

    public function fetchUser($data, $userAttributes)
    {
        $users = User::all();

        $foundUser = null;
        foreach ($users as $user) {
            if ($user->email === $data['email']) {
                $foundUser = $user;
                break;
            }
        }

        if (!$foundUser) {
            $user = new User();
            foreach ($userAttributes as $attribute) {
                $user->$attribute = $data[$attribute] ?? '';
            }
            $password = $data['password'] ?? '';
            if (empty($password)) {
                $password = \Str::random(15) . '!1';
                $user->password = $user->password_confirmation = $password;
            }
            $user->save();
        }

        return $user;
    }
}
