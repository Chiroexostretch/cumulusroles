<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Traits;

use RainLab\User\Models\User;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusRoles\Models\ClusterRole;
use Initbiz\CumulusRoles\Models\UserInvitationPivot;

/**
 * Remake of the invitation methods to match logic of typical relationships
 * while inviting, users doesn't have the roles yet, so
 * we have to imitate the behavior
 */
trait InvitationMethods
{
    /**
     * Remake of the user.roleForCluster($cluster) method
     * defined in the RolesHandler
     *
     * @return string name of the role
     */
    public function roleForCluster($user, $cluster)
    {
        if ($user instanceof User && $cluster instanceof Cluster) {
            $invitation = UserInvitationPivot::getByUserAndCluster($user, $cluster);
            if ($invitation->role_id === null) {
                return ClusterRole::ADMIN;
            } else {
                return ClusterRole::where('id', $invitation->role_id)->first();
            }
        }
    }
}
