<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Classes;

use Db;
use Str;
use Auth;
use Lang;
use Mail;
use Event;
use Validator;
use AjaxException;
use RainLab\User\Models\User;
use RainLab\User\Models\UserGroup;
use October\Rain\Support\Facades\Flash;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\CumulusRoles\Models\Settings;
use Initbiz\CumulusRoles\Models\ClusterRole;
use October\Rain\Exception\ValidationException;
use Initbiz\CumulusCore\Models\AutoAssignSettings;
use Initbiz\CumulusRoles\Models\UserInvitationPivot;

/**
 * Helper class to use in components for adding users to cluster
 * //TODO: this class is to rewrite and move to a different place
 */
class AddUserToCluster
{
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

        $user = User::where('email', $data['email'])->first();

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
                    $password = Str::random(15) . '!1';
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
}
