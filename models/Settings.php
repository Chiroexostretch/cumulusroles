<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\Models;

use Model;
use Cms\Classes\Page;

/**
 * Settings Model
 */
class Settings extends Model
{
    public const ACTIVATE_AUTO = 'auto';
    public const ACTIVATE_USER = 'user';

    public $implement = [
        'System.Behaviors.SettingsModel'
    ];

    public $settingsCode = 'initbiz_cumulusroles_settings';

    public $settingsFields = 'fields.yaml';

    public function initSettingsData()
    {
        $this->activate_mode = config('initbiz.cumulusroles::activateMode', self::ACTIVATE_AUTO);
        $this->activate_email_template = config('initbiz.cumulusroles::activateEmailTemplate', 'initbiz.cumulusroles::mail.activate_account');
        $this->allow_admin = "0";
        $this->update_enable = "0";
        $this->update_allow_password = "0";
        $this->update_allow_name = "0";
        $this->update_allow_email = "0";
        $this->update_allow_username = "0";
    }

    public function getActivateModeOptions()
    {
        return [
            self::ACTIVATE_AUTO => [
                'initbiz.cumulusroles::lang.settings.activate_mode_auto',
                'initbiz.cumulusroles::lang.settings.activate_mode_auto_comment'
            ],
            self::ACTIVATE_USER => [
                'initbiz.cumulusroles::lang.settings.activate_mode_user',
                'initbiz.cumulusroles::lang.settings.activate_mode_user_comment'
            ]
        ];
    }

    public function getActivateEmailTemplateOptions()
    {
        return \System\Models\MailTemplate::listAllTemplates();
    }

    public function getPasswordEmailTemplateOptions()
    {
        return \System\Models\MailTemplate::listAllTemplates();
    }

    public function getActivatepageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    /**
     * Returns user attributes that can be changed
     *
     * @return array $userAttributes
     */
    public static function getUpdateUserAttributes()
    {
        $userAttributes = [];
        if (self::get('update_enable')) {
            if (self::get('update_allow_password')) {
                array_push($userAttributes, 'password', 'password_confirmation');
            }

            if (self::get('update_allow_name')) {
                array_push($userAttributes, 'name', 'surname');
            }

            if (self::get('update_allow_email')) {
                $userAttributes[] = 'email';
            }

            if (self::get('update_allow_username')) {
                $userAttributes[] = 'username';
            }
        }

        return $userAttributes;
    }
}
