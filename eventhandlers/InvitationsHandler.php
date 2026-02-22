<?php

declare(strict_types=1);

namespace Initbiz\CumulusRoles\EventHandlers;

use Auth;
use Lang;
use Mail;
use Cms\Classes\Page;
use RainLab\User\Models\User;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusRoles\Models\Settings;
use Initbiz\CumulusRoles\Models\UserInvitationPivot;

/**
 * Class meant to send e-mails to invited users
 */
class InvitationsHandler
{
    public function subscribe($event)
    {
        $event->listen('initbiz.cumulusroles.invitationCreated', function ($code) {
            if (!Settings::get('disable_default_invitation_email')) {
                $invitation = UserInvitationPivot::getByCode($code);

                $cluster = Cluster::find($invitation->cluster_id);
                $user = User::find($invitation->user_id);

                //TODO: code page parameter should not be hardcoded
                $activationUrl = Page::url(Settings::get('activate_page'), ['code' => $code]);

                $vars = [
                    'user' => $user,
                    'creator' => Auth::getUser(),
                    'cluster' => $cluster,
                    'activationUrl' => $activationUrl,
                ];

                $mailTemplate = Settings::get('activate_email_template');

                Mail::send($mailTemplate, $vars, function ($message) use ($user) {
                    $message->to($user->email, $user->full_name);
                    $message->subject(Lang::get('initbiz.cumulusroles::lang.mail.activation_email_subject'));
                });
            }
        });
    }
}
