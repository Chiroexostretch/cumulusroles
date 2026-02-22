<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\EventHandlers;

use Db;
use Auth;
use RainLab\User\Models\User;
use Initbiz\InitDry\Classes\Helpers;
use October\Rain\Database\Collection;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusRoles\Models\Settings;
use Initbiz\CumulusRoles\Models\ClusterRole;
use Initbiz\CumulusCore\Controllers\Clusters;
use Initbiz\CumulusRoles\Models\UserInvitationPivot;

class RolesHandler
{
    public function subscribe($event)
    {
        $this->rainlabUser($event);
        $this->clusterForm($event);
        $this->userInvitationsToClusters($event);
        $this->canEnterFeature($event);
    }

    public function rainlabUser($event)
    {
        User::extend(function ($model) {
            $model->belongsToMany['roles'] = [
                Cluster::class,
                'table' => 'initbiz_cumuluscore_cluster_user',
                'pivot' => ['role_id'],
            ];

            $model->addDynamicMethod('roleForCluster', function ($cluster) use ($model) {
                foreach ($model->getRoles() as $clusterWithRole) {
                    if ((int) $clusterWithRole->pivot->cluster_id === $cluster->id) {
                        if ($clusterWithRole->pivot->role_id === null || $clusterWithRole->pivot->role_id === 0) {
                            return ClusterRole::ADMIN;
                        }
                        return ClusterRole::find($clusterWithRole->pivot->role_id);
                    }
                }
            });

            $model->addDynamicMethod('scopeSearch', function ($query, $filtered) {
                if (empty($filtered)) {
                    return $query;
                }

                return $query
                    ->where('name', 'like', '%' . $filtered . '%')
                    ->orWhere('surname', 'like', '%' . $filtered . '%');
            });

            $model->addDynamicMethod('scopeExcludeLoggedIn', function ($query) {
                $user = Auth::getUser();
                if ($user) {
                    return $query->where('id', '!=', $user->id);
                }
                return $query;
            });

            $model->addDynamicProperty('roles');
            $model->addDynamicMethod('getRoles', function () use ($model) {
                if (isset($model->roles)) {
                    return $model->roles;
                }
                return $model->roles = $model->roles()->get();
            });

            $model->addDynamicProperty('clustersWithRoles', []);
            $model->addDynamicMethod('getClustersForRole', function (string|ClusterRole $role) use ($model) {
                //If given role is string but not admin then return empty collection
                if (is_string($role) && $role !== ClusterRole::ADMIN) {
                    return collect();
                }

                //Cache to minimize the number of requests to the database
                $keyCLustersWithRoles = is_string($role) ? $role : $role->id;
                if (isset($model->clustersWithRoles[$keyCLustersWithRoles])) {
                    return $model->clustersWithRoles[$keyCLustersWithRoles];
                }

                //Treat the Admin role as null. This is because the admin role has no equivalent in the database.
                $roleId = is_string($role) ? null : $role->id;
                $clusterIds = \Db::table('initbiz_cumuluscore_cluster_user')
                    ->where('user_id', $model->id)
                    ->where('role_id', $roleId)
                    ->get('cluster_id')
                    ->pluck('cluster_id')
                    ->toArray();

                $clusters = Cluster::whereIn('id', $clusterIds)->get();
                //Cache to minimize the number of requests to the database
                $model->clustersWithRoles[$keyCLustersWithRoles] = $clusters;

                return $clusters;
            });
        });
    }

    public function userInvitationsToClusters($event)
    {
        Cluster::extend(function ($model) {
            $model->belongsToMany['users_invitations'] = [
                User::class,
                'table' => 'initbiz_cumulusroles_cluster_user_invitations',
                'pivot' => ['code', 'role_id', 'activated_at'],
                'pivotModel' => UserInvitationPivot::class,
            ];

            $model->addDynamicMethod('scopeActiveInvitations', function () use ($model) {
                $model->whereHas('users_invitations', function ($q) {
                    $q->where('initbiz_cumulusroles_cluster_user_invitations.activated_at', null)
                        ->where('initbiz_cumulusroles_cluster_user_invitations.deleted_at', null);
                });
            });
        });

        User::extend(function ($model) {
            $model->belongsToMany['clusters_invitations'] = [
                Cluster::class,
                'table' => 'initbiz_cumulusroles_cluster_user_invitations',
                'pivot' => ['code', 'role_id', 'activated_at'],
                'pivotModel' => UserInvitationPivot::class,
            ];

            /**
             * Get only those users who have pending invitations
             */
            $model->addDynamicMethod('scopeActiveInvitations', function ($query) use ($model) {
                return $query->whereHas('clusters_invitations', function ($q) {
                    $q->where('initbiz_cumulusroles_cluster_user_invitations.activated_at', null)
                        ->where('initbiz_cumulusroles_cluster_user_invitations.deleted_at', null);
                });
            });

            /**
             * Get only those users who had invitations for particular cluster
             */
            $model->addDynamicMethod('scopeInvitedToCluster', function ($query, $cluster) use ($model) {
                return $query->whereHas('clusters_invitations', function ($q) use ($cluster) {
                    $q->where('cluster_id', $cluster->id);
                });
            });
        });
    }

    public function clusterForm($event)
    {
        Cluster::extend(function ($model) {
            $model->belongsToMany['users'] = [
                User::class,
                'table' => 'initbiz_cumuluscore_cluster_user',
                'pivot' => ['role_id'],
            ];

            $model->belongsToMany['roles'] = [
                ClusterRole::class,
                'table' => 'initbiz_cumulusroles_clusters_cluster_roles',
                'timestamps' => true,
            ];

            /**
             * Get role of the user in this cluster
             *
             * @return ClusterRole|ClusterRole::ADMIN
             */
            $model->addDynamicMethod('userRole', function ($user) use ($model) {
                return $user->roleForCluster($model);
            });

            /**
             * Get users that have following role in the cluster
             *
             * @return Collection<User>
             */
            $model->addDynamicMethod('getUsersForRole', function ($role = null) use ($model) {
                $role = $model->roles()->where('name', $role)->first();

                if ($role) {
                    $users = $model->users()->wherePivot('role_id', $role->id)->get();
                } else {
                    $users = $model->users()->wherePivot('role_id', null)->get();
                }

                return $users;
            });

            /**
             * List all roles from the cluster
             *
             * @return array of id => name
             */
            $model->addDynamicMethod('listRoles', function () use ($model) {
                $options = [];
                if (Settings::get('allow_admin') === "1") {
                    $options[ClusterRole::ADMIN] = 'initbiz.cumulusroles::lang.role.admin';
                }

                foreach ($model->getRoles() as $role) {
                    $options[$role->id] = $role->name;
                }

                return $options;
            });

            /**
             * Set role for user in this cluster
             *
             * @param User $user
             * @param ClusterRole|ClusterRole::ADMIN $role
             * @return void
             */
            $model->addDynamicMethod('setUserRole', function (User $user, $role) use ($model) {
                Db::transaction(function () use ($user, $role, $model) {
                    $model->users()->detach($user);

                    if (Settings::get('allow_admin') && $role === ClusterRole::ADMIN) {
                        $model->users()->attach($user);
                    } elseif ($role instanceof ClusterRole) {
                        $model->users()->attach($user, ['role_id' => $role->id]);
                    } else {
                        throw new \Exception("Cannot use object of class " . get_class($role) . " as cluster role");
                    }

                    $model->save();
                });
            });

            $model->addDynamicProperty('roles');

            /**
             * Get roles for the cluster
             *
             * @return Collection
             */
            $model->addDynamicMethod('getRoles', function () use ($model) {
                if (isset($model->roles)) {
                    return $model->roles;
                }
                return $model->roles = $model->roles()->get();
            });

            /**
             * Checks if user can enter feature in the cluster
             *
             * @param string $featureCode
             * @param User|null $user
             * @return boolean
             */
            $model->addDynamicMethod('userCanEnterFeature', function (string $featureCode, ?User $user = null) use ($model) {
                if (!$user) {
                    $user = Helpers::getUser();
                }

                if (!$user) {
                    return false;
                }

                $role = $user->roleForCluster($model);
                if ($role === ClusterRole::ADMIN) {
                    return true;
                }

                if ($role->hasFeature($featureCode)) {
                    return true;
                }

                return false;
            });

            /**
             * Check if user can enter any of features supplied
             *
             * @param mixed $featureCodes any object that can be casted to array
             * @return bool
             */
            $model->addDynamicMethod('userCanEnterAnyFeature', function (?array $featureCodes, ?User $user = null) use ($model) {
                $featureCodes = (array) $featureCodes;
                foreach ($featureCodes as $featureCode) {
                    if ($model->userCanEnterFeature($featureCode, $user)) {
                        return true;
                    }
                }

                return false;
            });
        });

        Clusters::extend(function ($controller) {
            // Dynamic extending the relation widgets doesn't work
            // This particular code was moved to Clusters controller and from there
            // to classes widgetExtender class
            // $controller->addDynamicMethod('relationExtendManageWidget', function ($widget, $field, $model) {
            // });

            $controller->addDynamicProperty('relationConfig', '$/initbiz/cumulusroles/config/clusters_relation_config.yaml');
            $controller->implement[] = 'Backend.Behaviors.RelationController';
        });

        Clusters::extendFormFields(function ($widget) {
            if (!$widget->model instanceof Cluster) {
                return;
            }

            $widget->removeField('users');

            $config = [
                'users' => [
                    'tab'       => 'initbiz.cumuluscore::lang.cluster.users',
                    'type'      => 'partial',
                    'path'      => '$/initbiz/cumulusroles/config/_users.htm',
                ],
                'roles' => [
                    'tab'       => 'initbiz.cumulusroles::lang.role.roles_tab',
                    'type'      => 'partial',
                    'path'      => '$/initbiz/cumulusroles/config/_roles.htm',
                ],
            ];

            $widget->addTabFields($config);
        });
    }

    public function canEnterFeature($event)
    {
        $event->listen('initbiz.cumuluscore.canEnterFeature', function ($cluster, $featureCode, &$can) {
            // If there's no user, do nothing
            $user = Helpers::getUser();
            if (!$user) {
                return $can;
            }

            // If any handler claimed the user doesn't have access, assume that's correct
            if (!$can) {
                return;
            }

            // If cluster doesn't have access to the feature, user can't have access, too
            if (!$cluster->hasFeature($featureCode)) {
                return;
            }

            $can = $cluster->userCanEnterFeature($featureCode, $user);
        });
    }
}
