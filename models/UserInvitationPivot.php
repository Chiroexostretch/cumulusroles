<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Models;

use Db;
use Str;
use Event;
use Carbon\Carbon;
use October\Rain\Database\Pivot;
use Initbiz\CumulusCore\Classes\Helpers;

/**
 * User-Invitation Pivot Model
 * At first I thought it can be used easily as a nice model to the pivot
 * It turned out I couldn't find a way to use it
 *
 * If you find how to use this model as a typical model (with Eloquent queries)
 * you can take care of the refactor. Hopefully you will - I don't like how it's done now.
 */
class UserInvitationPivot extends Pivot
{
    /**
     * Create invitation
     *
     * @param Cluster $cluster
     * @param User $user
     * @param Role|string $role Either Role instance or ClusterRole::ADMIN
     * @return StdClass
     */
    public static function createInvitation($cluster, $user, $pivotData)
    {
        $role = $pivotData['role'];
        unset($pivotData['role']);
        if ($role === ClusterRole::ADMIN) {
            $role = null;
        } else {
            $role = $role->id;
        }

        $code = Str::random(50);

        $currentInvitation = self::getByUserAndCluster($user, $cluster);

        if (!empty($currentInvitation)) {
            self::markAsDeleted($currentInvitation->code);
        }

        // Get the default pivot data and add custom attributes if required
        $pivotData = [
            'code' => $code,
            'role_id' => $role,
            'created_at' => Carbon::now(),
        ] + $pivotData;

        $cluster->users_invitations()->add($user, $pivotData);

        Event::fire('initbiz.cumulusroles.invitationCreated', [$code]);

        // The default notification is in the EventHandlers - InvitationsHandler
    }

    /**
     * Update the invitation using user and cluster
     *
     * @param User $user
     * @param Cluster $cluster
     * @param array $params
     * @return void
     */
    public static function updatePivotUserCluster($user, $cluster, $params)
    {
        $invitation = self::getByUserAndCluster($user, $cluster);
        self::updatePivot($invitation->code, $params);
    }

    /**
     * Update the invitation using code
     *
     * @param string $code
     * @param array $params
     * @return void
     */
    public static function updatePivot($code, $params)
    {
        self::getPendingQuery($code)->update($params);
    }

    /**
     * Get pivot record using user and cluster objects
     *
     * @param string $code
     * @param Cluster|null $cluster
     * @return StdClass
     */
    public static function getByUserAndCluster($user, $cluster = null)
    {
        if ($cluster === null) {
            $cluster = Helpers::getCluster();
        }

        return self::getPendingQuery()
                   ->where('cluster_id', $cluster->id)
                   ->where('user_id', $user->id)
                   ->first();
    }

    /**
     * Get pivot record using code
     *
     * @param string $code
     * @return StdClass
     */
    public static function getByCode($code)
    {
        return self::getPendingQuery($code)->first();
    }

    /**
     * Mark the code as activated = used
     *
     * @param string $code
     * @return boolean
     */
    public static function markAsActivated($code)
    {
        try {
            $invitationQuery = self::getPendingQuery($code);
            $invitation = $invitationQuery->first();
            $invitationQuery->update(['activated_at' => Carbon::now()]);
        } catch (\Throwable $th) {
            trace_log($th);
            return false;
        }

        Event::fire('initbiz.cumulusroles.invitationActivated', [$invitation]);

        return true;
    }

    /**
     * Mark the code as deleted
     *
     * @param string $code
     * @return boolean
     */
    public static function markAsDeleted($code)
    {
        try {
            self::getPendingQuery($code)->update(['deleted_at' => Carbon::now()]);
        } catch (\Throwable $th) {
            trace_log($th);
            return false;
        }

        return true;
    }

    /**
     * Get QueryBuilder which filters only pending invitations
     * ignoring deleted an already activated
     *
     * @param string $code
     * @return QueryBuilder
     */
    public static function getPendingQuery($code = null)
    {
        $query = self::getRawQuery()
              ->where('activated_at', null)
              ->where('deleted_at', null);

        if (!empty($code)) {
            $query = $query->where('code', $code);
        }

        return $query;
    }

    /**
     * Get raw query to access the invitations
     *
     * @return QueryBuilder
     */
    public static function getRawQuery()
    {
        return Db::table('initbiz_cumulusroles_cluster_user_invitations');
    }
}
