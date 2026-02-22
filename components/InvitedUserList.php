<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Components;

use Lang;
use Flash;
use Redirect;
use RainLab\User\Models\User;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\CumulusRoles\Models\Settings;
use October\Rain\Exception\AjaxException;
use Initbiz\CumulusRoles\Models\ClusterRole;
use Initbiz\CumulusRoles\Models\UserInvitationPivot;

class InvitedUserList extends UserList
{
    use \Initbiz\CumulusRoles\Traits\InvitationMethods;

    /**
     * Custom parameters to be saved to pivot
     *
     * @var array
     */
    protected $pivotData = [];

    protected $relation = 'users_invitations';

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.invited_user_list.name',
            'description' => 'initbiz.cumulusroles::lang.components.invited_user_list.description'
        ];
    }

    // AJAX handlers

    public function onResendInvitation()
    {
        $cluster = Helpers::getCluster();

        if (!$cluster->canEnterFeature('initbiz.cumulusroles.change_cluster_user')) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.sending_failed'));
        }

        $userId = post('user_id');

        if (empty($userId)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.sending_failed'));
        }

        $userIds = $cluster->users_invitations()->get()->pluck('id')->toArray();
        // You cannot manage invitations that are not in the current cluster
        if (!in_array($userId, $userIds, true)) {
            throw new AjaxException(Lang::get('initbiz.cumulusroles::lang.flash.sending_failed'));
        }

        $user = User::find($userId);

        $invitation = UserInvitationPivot::getByUserAndCluster($user, $cluster);

        if (Settings::get('allow_admin') === "1" && $invitation->role_id === null) {
            $role = ClusterRole::ADMIN;
        } else {
            $role = ClusterRole::where('id', $invitation->role_id)->first();
        }

        $this->pivotData['role'] = $role;

        UserInvitationPivot::createInvitation($cluster, $user, $this->getPivotData());

        Flash::success(Lang::get('initbiz.cumulusroles::lang.flash.sending_succeed'));
        return Redirect::refresh();
    }

    /**
     * Overwritten method to change the default behavior to list users
     * and list invitations instead (which have the same structure)
     *
     * @return Collection of users' invitations
     */
    public function getUsers()
    {
        $cluster = Helpers::getCluster();
        return User::activeInvitations()->invitedToCluster($cluster)->get();
    }

    public function getPivotData()
    {
        return $this->pivotData;
        $cluster = Helpers::getCluster();

        // It was already validated in the onResendInvitation
        $user = User::find(post('user_id'));

        $invitation = UserInvitationPivot::getByUserAndCluster($user, $cluster);

        return parent::getPivotData() + [
            'relationship' => post('relationship'),
        ];
    }
}
