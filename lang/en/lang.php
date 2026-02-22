<?php

declare(strict_types=1);

return [
    'plugin' => [
        'name' => 'CumulusRoles',
        'description' => 'Add management of users and roles for your clusters',
    ],

    'role' => [
        'label' => 'Role',
        'name' => 'Name',
        'code' => 'Code',
        'role_relation' => 'Role',
        'roles_tab' => 'Roles',
        'admin' => 'Admin (Full access)',
        'features' => 'Features',
        'relation_label' => 'role',
    ],

    'user_form' => [
        'user_first_name' => 'First name',
        'user_surname' => 'Surname',
        'user_phone_number' => 'Phone number',
        'user_email' => 'E-mail',
        'user_phone_number' => 'Phone number',
        'user_password' => 'Password',
        'user_password_confirmation' => 'Password confirmation',
        'user_role' => 'Role',
        'save_button' => 'Add user',
        'update_button' => 'Update user',
    ],

    'user_list' => [
        'user_email' => 'E-mail',
        'user_actions' => 'Actions',
        'edit_user' => 'Edit user',
        'edit_button' => 'Edit',
        'remove_user_confirm' => 'Do you really want to remove the user?',
        'remove_user' => 'Remove user',
        'remove_button' => 'Remove',
    ],

    'role_form' => [
        'role_name' => 'Role name',
        'add_button' => 'Add role',
        'feature_name' => 'Permission name',
        'feature_grant' => 'Granted',
        'save_button' => 'Save role',
        'update_button' => 'Update role',
    ],

    'role_list' => [
        'role_name' => 'Name',
        'role_actions' => 'Actions',
        'edit_role' => 'Edit role',
        'edit_button' => 'Edit',
        'remove_role_confirm' => 'Are you sure you want to remove the role? Ensure no users belong to the role.',
        'remove_role' => 'Remove role',
        'remove_button' => 'Remove',
    ],

    'components' => [
        'user_list' => [
            'name' => 'User list',
            'description' => 'List users in the current cluster',
        ],

        'add_user' => [
            'name' => 'Add user',
            'description' => 'Add users to current cluster',
            'activation_email_subject' => 'Activate your account',
        ],

        'role_list' => [
            'name' => 'List roles',
            'description' => 'List roles in the current cluster',
        ],

        'add_role' => [
            'name' => 'Add role',
            'description' => 'Add roles to the current cluster',
        ],

        'update_user' => [
            'name' => 'Update user',
            'description' => 'Update a user from the current cluster',
            'user_id' => 'User ID',
            'user_id_desc' => 'ID of the user you want to update using the component',
        ],

        'update_role' => [
            'name' => 'Update role',
            'description' => 'Update a role from the current cluster',
            'role_id' => 'Role ID',
            'role_id_desc' => 'ID of the role to change',
        ],

        'activate_user' => [
            'password' => 'Password',
            'password_confirmation' => 'Password confirmation',
            'save_button' => 'Save',
            'name' => 'Activate user',
            'description' => 'Activate user',
            'code_param' => 'Param code',
            'code_param_desc' => 'Param code',
            'redirect_page' => 'Choose redirect page',
            'redirect_page_desc' => 'Choose redirect page',
        ],

        'invited_user_list' => [
            'name' => 'Invited users list',
            'description' => 'Invited users list',
        ],
    ],

    'features' => [
        'list_cluster_users' => 'List users',
        'list_cluster_users_desc' => 'List users in the cluster',
        'change_cluster_user' => 'Change user',
        'change_cluster_user_desc' => 'Manage users in the cluster',
        'add_cluster_user' => 'Add user',
        'add_cluster_user_desc' => 'Add users to the cluster',
        'remove_cluster_user' => 'Remove user',
        'remove_cluster_user_desc' => 'Remove users from clusters',
        'list_cluster_roles' => 'List roles',
        'list_cluster_roles_desc' => 'List roles of the cluster',
        'change_cluster_roles' => 'Change role',
        'change_cluster_roles_desc' => 'Manage roles in the cluster',
        'add_cluster_roles' => 'Add role',
        'add_cluster_roles_desc' => 'Add roles to the cluster',
        'remove_cluster_roles' => 'Remove role',
        'remove_cluster_roles_desc' => 'Remove role from the cluster',
        'reset_cluster_user_password' => 'Reset user password',
        'reset_cluster_user_password_desc' => 'Reset password of users in the cluster',
    ],

    'flash' => [
        'saving_failed' => 'Saving failed',
        'saving_succeed' => 'Saving succeeded',
        'cannot_update_user' => 'You cannot update the user',
        'cannot_list_users' => 'You cannot list users',
        'cannot_list_roles' => 'You cannot list roles',
        'removing_failed' => 'Removing failed',
        'removing_succeed' => 'Removed successfully',
        'cannot_update_role' => 'Cannot update role',
        'users_belong' => 'You cannot delete a role with users bound. Change the roles for the users first.',
        'sending_succeed' => 'Your Message has been Sent',
        'sending_failed' => 'Sending failed',
    ],

    'settings' => [
        'activation_tab' => 'Activation',
        'update_tab' => 'Activation',
        'user_management_tab' => 'User management',
        'settings_label' => 'Cumulus roles',
        'settings_description' => 'Roles settings',
        'activate_mode' => 'Activate mode',
        'activate_mode_comment' => 'How users added from frontend should be activated',
        'activate_mode_auto' => 'Auto',
        'activate_mode_auto_comment' => 'Activate user automatically after adding',
        'activate_mode_user' => 'User',
        'activate_mode_user_comment' => 'Send invitation to the user after adding',
        'activate_email_template' => 'E-mail template to send activation link to user',
        'disable_default_invitation_email' => 'Disable default invitation email',
        'password_email_template' => 'E-mail template to send password to user',
        'activate_page' => 'Page with the code to build URL for activation',
        'allow_admin' => 'Allow adding admins',
        'allow_admin_desc' => 'Let admins add other admins to their clusters',
        'update_enable' => 'Let admins update user\'s details',
        'update_allow_password' => 'Let admins update user\'s password',
        'update_allow_name' => 'Let admins update user\'s name',
        'update_allow_email' => 'Let admins update user\'s email',
        'update_allow_username' => 'Let admins update user\'s username',
    ],

    'permissions' => [
        'access_settings' => 'Access to Cumulus Roles settings',
    ],

    'mail' => [
        'activation_email_subject' => 'Activate your account',
        'password_email_subject' => 'New account created',
    ],

    'clusters_with_feature_filter_receiver' => [
        'label' => 'Clusters with filtering users by features',
    ],

    'plans_with_feature_filter_receiver' => [
        'label' => 'Plan with filtering users by features',
    ],

    'subscription_ending_with_feature' => [
        'label' => 'Subscription ending - with feature filtering',
        'features' => 'Features',
        'features_comment' => 'If you want to filter by feature users to announce, select the features',
        'plans' => 'Plans',
        'ending_in' => 'Ending in',
    ],

    'subscription_started_with_feature' => [
        'label' => 'Subscription started - with feature filtering',
        'features' => 'Features',
        'features_comment' => 'If you want to filter by feature users to announce, select the features',
        'plans' => 'Plans',
        'started_days_ago' => 'How many days ago it started',
    ],

    'payment_failed_with_feature' => [
        'label' => 'Payment failed - with feature filtering',
    ],

    'plan_changed_with_feature' => [
        'label' => 'Plan changed - with feature filtering',
    ],

    'plan_prolong_with_feature' => [
        'label' => 'Plan prolong - with feature filtering',
    ],

    'announcers' => [
        'with_features_filter_category_label' => 'With feature filtering',
    ],
];
