<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Components;

use Db;
use Event;
use Initbiz\CumulusRoles\Models\ClusterRole;
use Initbiz\CumulusRoles\Models\UserInvitationPivot;

class UpdateInvitedUser extends UpdateUser
{
    use \Initbiz\CumulusRoles\Traits\InvitationMethods;

    /**
     * Cluster relation name to fetch users by
     *
     * @var string
     */
    protected $relation = 'users_invitations';

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.components.update_invited_user.name',
            'description' => 'initbiz.cumulusroles::lang.components.update_invited_user.description'
        ];
    }

    protected function saveUser($user, $cluster, $role)
    {
        Db::transaction(function () use ($user, $cluster, $role) {
            $invitation = UserInvitationPivot::getByUserAndCluster($user, $cluster);
            $invitationQuery = UserInvitationPivot::getPendingQuery($invitation->code);

            if ($role === ClusterRole::ADMIN) {
                $role = null;
            } else {
                $role = $role->id;
            }

            $invitationQuery->update(['role_id' => $role]);
            $user->save();
            Event::fire('initbiz.cumulusroles.invitedUserUpdatedByAdmin', [$user, $cluster, $role]);
        });
    }
}
