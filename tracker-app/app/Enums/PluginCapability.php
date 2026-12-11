<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Something a plugin can do to the site that an administrator should know about
 * before turning it on. A plugin lists the ones it uses in plugin.json
 * "capabilities", and a hook it has not listed refuses to run.
 *
 * This tells administrators what a plugin does and stops a plugin quietly doing
 * more. It is not a sandbox: a plugin is PHP code with the app's full access.
 */
enum PluginCapability: string
{
    use HasEnumHelpers;

    case MIDDLEWARE = 'middleware';
    case EVENTS = 'events';
    case FORMS = 'forms';
    case LOGIN = 'login';
    case DONATIONS = 'donations';
    case CLUB_DATA = 'club-data';
    case SCHEDULE = 'schedule';
    case WEBHOOKS = 'webhooks';

    /**
     * A short name for the Plugins page, in the current language.
     */
    public function label(): string
    {
        return match ($this)
        {
            self::MIDDLEWARE => __('enums.Every page request'),
            self::EVENTS => __('enums.Reacts to site events'),
            self::FORMS => __('enums.Form fields'),
            self::LOGIN => __('enums.Sign-in'),
            self::DONATIONS => __('enums.Donations'),
            self::CLUB_DATA => __('enums.Club rosters'),
            self::SCHEDULE => __('enums.Scheduled tasks'),
            self::WEBHOOKS => __('enums.Webhooks'),
        };
    }

    /**
     * What it lets the plugin do, as a sentence in the current language.
     */
    public function explanation(): string
    {
        return match ($this)
        {
            self::MIDDLEWARE => __('admin.Runs on every page request.'),
            self::EVENTS => __('admin.Reacts when things happen, such as events being posted.'),
            self::FORMS => __('admin.Adds fields to core forms and permission requests, and saves them.'),
            self::LOGIN => __('admin.Adds a way to sign in.'),
            self::DONATIONS => __('admin.Adds donations from another system to troopers\' totals.'),
            self::CLUB_DATA => __('admin.Changes club rosters and costumes from outside records.'),
            self::SCHEDULE => __('admin.Runs scheduled tasks.'),
            self::WEBHOOKS => __('admin.Receives webhooks from another system.'),
        };
    }

    public function description(): string
    {
        return match ($this)
        {
            self::MIDDLEWARE => 'runs on every page request',
            self::EVENTS => 'reacts when things happen, such as events being posted',
            self::FORMS => 'adds fields to core forms and permission requests, and saves them',
            self::LOGIN => 'adds a way to sign in',
            self::DONATIONS => 'adds donations from another system to troopers\' totals',
            self::CLUB_DATA => 'changes club rosters and costumes from outside records',
            self::SCHEDULE => 'runs scheduled tasks',
            self::WEBHOOKS => 'receives webhooks from another system',
        };
    }
}
