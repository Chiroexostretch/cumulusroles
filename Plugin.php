<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles;

use Event;
use System\Classes\PluginBase;
use Illuminate\Database\Connection;
use Initbiz\InitDry\Database\Connections\SQLiteLegacyConnection;

/**
 * CumulusRoles Plugin Information File
 */
class Plugin extends PluginBase
{
    public $require = [
        'Initbiz.CumulusCore',
    ];

    public function __construct($app)
    {
        Connection::resolverFor('sqlite', function ($connection, $database, $prefix, $config) {
            return new SQLiteLegacyConnection($connection, $database, $prefix, $config);
        });

        if (app()->runningUnitTests()) {
            $this->require = array_merge($this->require, [
                'Initbiz.CumulusAnnouncements',
                // 'Initbiz.CumulusSubscriptions',
            ]);
        }

        return parent::__construct($app);
    }

    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'        => 'initbiz.cumulusroles::lang.plugin.name',
            'description' => 'initbiz.cumulusroles::lang.plugin.description',
            'author'      => 'Initbiz',
            'icon'        => 'icon-users'
        ];
    }

    /**
     * Boot method, called right before the request route.
     *
     * @return array
     */
    public function boot()
    {
        Event::subscribe(\Initbiz\CumulusRoles\EventHandlers\RolesHandler::class);
        Event::subscribe(\Initbiz\CumulusRoles\EventHandlers\InvitationsHandler::class);
    }

    public function registerComponents()
    {
        return [
            \Initbiz\CumulusRoles\Components\ActivateUser::class => 'activateUser',
            \Initbiz\CumulusRoles\Components\AddRole::class => 'addRole',
            \Initbiz\CumulusRoles\Components\AddUser::class => 'addUser',
            \Initbiz\CumulusRoles\Components\InvitedUserList::class => 'invitedUserList',
            \Initbiz\CumulusRoles\Components\RoleList::class => 'roleList',
            \Initbiz\CumulusRoles\Components\UpdateRole::class => 'updateRole',
            \Initbiz\CumulusRoles\Components\UpdateUser::class => 'updateUser',
            \Initbiz\CumulusRoles\Components\UserList::class => 'userList',
        ];
    }

    public function registerCumulusFeatures()
    {
        return [
            'initbiz.cumulusroles.list_cluster_users' => [
                'name' => 'initbiz.cumulusroles::lang.features.list_cluster_users',
                'description' => 'initbiz.cumulusroles::lang.features.list_cluster_users_desc',
            ],
            'initbiz.cumulusroles.change_cluster_user' => [
                'name' => 'initbiz.cumulusroles::lang.features.change_cluster_user',
                'description' => 'initbiz.cumulusroles::lang.features.change_cluster_user_desc',
            ],
            'initbiz.cumulusroles.add_cluster_user' => [
                'name' => 'initbiz.cumulusroles::lang.features.add_cluster_user',
                'description' => 'initbiz.cumulusroles::lang.features.add_cluster_user_desc',
            ],
            'initbiz.cumulusroles.remove_cluster_user' => [
                'name' => 'initbiz.cumulusroles::lang.features.remove_cluster_user',
                'description' => 'initbiz.cumulusroles::lang.features.remove_cluster_user_desc',
            ],
            'initbiz.cumulusroles.list_cluster_roles' => [
                'name' => 'initbiz.cumulusroles::lang.features.list_cluster_roles',
                'description' => 'initbiz.cumulusroles::lang.features.list_cluster_roles_desc',
            ],
            'initbiz.cumulusroles.change_cluster_roles' => [
                'name' => 'initbiz.cumulusroles::lang.features.change_cluster_roles',
                'description' => 'initbiz.cumulusroles::lang.features.change_cluster_roles_desc',
            ],
            'initbiz.cumulusroles.add_cluster_roles' => [
                'name' => 'initbiz.cumulusroles::lang.features.add_cluster_roles',
                'description' => 'initbiz.cumulusroles::lang.features.add_cluster_roles_desc',
            ],
            'initbiz.cumulusroles.remove_cluster_roles' => [
                'name' => 'initbiz.cumulusroles::lang.features.remove_cluster_roles',
                'description' => 'initbiz.cumulusroles::lang.features.remove_cluster_roles_desc',
            ],
            'initbiz.cumulusroles.reset_cluster_user_password' => [
                'name' => 'initbiz.cumulusroles::lang.features.reset_cluster_user_password',
                'description' => 'initbiz.cumulusroles::lang.features.reset_cluster_user_password_desc',
            ],
        ];
    }

    public function registerSettings()
    {
        return [
            'settings' => [
                'label'         => 'initbiz.cumulusroles::lang.settings.settings_label',
                'description'   => 'initbiz.cumulusroles::lang.settings.settings_description',
                'category'      => 'initbiz.cumuluscore::lang.settings.menu_category',
                'icon'          => 'icon-users',
                'class'         => 'Initbiz\CumulusRoles\Models\Settings',
                'permissions'   => ['initbiz.cumulusroles.access_settings'],
                'order'         => 500
            ],
        ];
    }

    public function registerCumulusAnnouncementsReceivers(): array
    {
        return [
            \Initbiz\CumulusRoles\Receivers\PlansWithFeatureFilterReceiver::class,
            \Initbiz\CumulusRoles\Receivers\ClustersWithFeatureFilterReceiver::class,
        ];
    }

    public function registerCumulusAnnouncerTypes()
    {
        return [
            \Initbiz\CumulusRoles\AnnouncerTypes\SubscriptionEndingWithFeature::class,
            \Initbiz\CumulusRoles\AnnouncerTypes\SubscriptionStartedWithFeature::class,
            \Initbiz\CumulusRoles\AnnouncerTypes\PaymentFailedWithFeature::class,
            \Initbiz\CumulusRoles\AnnouncerTypes\PlanChangedWithFeature::class,
            \Initbiz\CumulusRoles\AnnouncerTypes\PlanProlongWithFeature::class,
        ];
    }

    public function registerMailTemplates()
    {
        return [
            'initbiz.cumulusroles::mail.activate_account',
            'initbiz.cumulusroles::mail.new_password',
        ];
    }
}
