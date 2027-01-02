<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo;

use App\Events\EventClosed;
use App\Events\EventPosted;
use App\Events\EventWatchChanging;
use App\Models\Event;
use App\Models\EventGuest;
use App\Models\EventTrooper;
use App\Models\EventType;
use App\Models\Organization;
use App\Models\Trooper;
use App\Plugins\PluginForms;
use App\Plugins\PluginGuard;
use App\Plugins\PluginServiceProvider;
use App\Services\SystemCheckResult;
use Hyperdrive\Events\MessageHandled;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use TroopTracker\Plugins\Xenforo\Auth\XenforoLoginProvider;
use TroopTracker\Plugins\Xenforo\Console\ImportEnvCommand;
use TroopTracker\Plugins\Xenforo\Console\SyncThreadPrefixesCommand;
use TroopTracker\Plugins\Xenforo\Console\SyncUserCommand;
use TroopTracker\Plugins\Xenforo\Console\SyncUsersCommand;
use TroopTracker\Plugins\Xenforo\Donations\XenforoDonationSource;
use TroopTracker\Plugins\Xenforo\Donations\XenforoProfile;
use TroopTracker\Plugins\Xenforo\ForumGroups\ForumGroupRequests;
use TroopTracker\Plugins\Xenforo\Http\Controllers\AccountLinkController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\AccountLinkRequiredController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\EnterTrackerController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\UpdateForumTrooperThemeController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumReplyController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\SearchForumMembersController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ShowForumAttachmentController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\WebhookController;
use TroopTracker\Plugins\Xenforo\Http\Middleware\CheckXenforoBan;
use TroopTracker\Plugins\Xenforo\Http\Middleware\EnsureXenforoLinked;
use TroopTracker\Plugins\Xenforo\Jobs\SyncForumThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Listeners\ArchiveEventThread;
use TroopTracker\Plugins\Xenforo\Listeners\CreateEventThread;
use TroopTracker\Plugins\Xenforo\Listeners\SyncThreadPrefixesOnSettingsSave;
use TroopTracker\Plugins\Xenforo\Listeners\SyncThreadWatch;
use TroopTracker\Plugins\Xenforo\Messages\ImportXenforoEnv;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Models\EventTypeForum;
use TroopTracker\Plugins\Xenforo\Models\OrganizationForum;
use TroopTracker\Plugins\Xenforo\Notifications\EventForumPostNotification;
use TroopTracker\Plugins\Xenforo\Notifications\ForumMentionNotification;
use TroopTracker\Plugins\Xenforo\Notifications\ForumPostCommandStaffNotification;
use TroopTracker\Plugins\Xenforo\Observers\EventGuestThreadObserver;
use TroopTracker\Plugins\Xenforo\Observers\EventThreadObserver;
use TroopTracker\Plugins\Xenforo\Observers\EventTrooperThreadObserver;
use TroopTracker\Plugins\Xenforo\Observers\TrooperThemeObserver;
use TroopTracker\Plugins\Xenforo\Socialite\XenforoProvider;
use TroopTracker\Plugins\Xenforo\Support\AddonVersionCheck;
use TroopTracker\Plugins\Xenforo\Support\ForumAlerts;
use TroopTracker\Plugins\Xenforo\Threads\EventComments;

class XenforoServiceProvider extends PluginServiceProvider
{
    /**
     * Settings saved on the plugin's page win over the matching .env values.
     */
    public const SETTING_CONFIG = [
        'base_url' => 'plugins.xenforo.base_url',
        'name' => 'plugins.xenforo.name',
        'api_key' => 'plugins.xenforo.api_key',
        'api_user' => 'plugins.xenforo.api_user',
        'client_id' => 'plugins.xenforo.client_id',
        'client_secret' => 'plugins.xenforo.client_secret',
        'redirect' => 'plugins.xenforo.redirect',
        'webhook_secret' => 'plugins.xenforo.webhook_secret',
        'forum_key' => 'plugins.xenforo.forum_key',
        'require_xenforo' => 'plugins.xenforo.require_xenforo',
        'bell_alerts' => 'plugins.xenforo.bell_alerts',
        'use_prefixes' => 'plugins.xenforo.use_prefixes',
        'prefix_open' => 'plugins.xenforo.prefixes.open',
        'prefix_full' => 'plugins.xenforo.prefixes.full',
        'prefix_cancelled' => 'plugins.xenforo.prefixes.cancelled',
        'prefix_completed' => 'plugins.xenforo.prefixes.completed',
    ];

    protected function registerPlugin(): void
    {
        $this->applySettingsToConfig();

        // Per request, so the service record's slots and totals share one lookup.
        $this->app->scoped(XenforoProfile::class);
        $this->app->scoped(EventComments::class);
    }

    public function bootPlugin(): void
    {
        $this->commands([
            ImportEnvCommand::class,
            SyncUserCommand::class,
            SyncUsersCommand::class,
            SyncThreadPrefixesCommand::class,
        ]);

        $this->registerLogin();
        $this->addToSlot('navbar.member-links', 'xenforo::navbar.forum-link');
        $this->registerBellAlerts();
        $this->addWebMiddleware(EnsureXenforoLinked::class);
        $this->addWebMiddleware(CheckXenforoBan::class);
        $this->registerAccountRoutes();
        $this->registerForumEntryRoute();
        $this->registerServiceRecord();
        $this->registerEventThreads();
        $this->registerOrganizationFields();
        $this->registerEventTypeForums();
        $this->addPermissionRequestExtension(ForumGroupRequests::class);
        $this->addToSlot(
            'admin.dashboard.cards',
            'xenforo::admin.dashboard-card',
            when: fn (): bool => (bool) Auth::user()?->is_administrator,
        );

        $this->schedule(function (Schedule $schedule): void
        {
            $schedule->command(SyncUsersCommand::class)->hourly();
        });

        $this->addSystemCheck(
            'xenforo::plugin.XenForo API',
            fn (): bool => filled(config('plugins.xenforo.base_url'))
                && filled(config('plugins.xenforo.api_key')),
        );
        $this->addSystemCheck(
            'xenforo::plugin.XenForo add-on 1.3.0 or newer',
            fn (): SystemCheckResult => app(AddonVersionCheck::class)(),
        );
    }

    private function registerBellAlerts(): void
    {
        $this->app->scoped(ForumAlerts::class);

        $this->addBellCount(fn (Trooper $trooper): int => app(ForumAlerts::class)->for($trooper)['count']);
        $this->addToSlot(
            'navbar.notifications',
            'xenforo::navbar.forum-alerts',
            fn (): array => ['forum_alerts' => app(ForumAlerts::class)->for(Auth::user())],
            fn (): bool => Auth::user() instanceof Trooper
                && app(ForumAlerts::class)->for(Auth::user())['count'] > 0,
        );
    }

    private function registerLogin(): void
    {
        Socialite::extend('xenforo', fn (): XenforoProvider => Socialite::buildProvider(
            XenforoProvider::class,
            config('plugins.xenforo'),
        ));

        $this->addLoginProvider(XenforoLoginProvider::class);
    }

    /**
     * Saves the .env values on the settings page, so the .env lines can go.
     */
    public function pluginEnabled(): void
    {
        ImportXenforoEnv::call();
    }

    private function registerServiceRecord(): void
    {
        $this->addDonationSource(XenforoDonationSource::class);
        $this->addToSlot('service-records.trooper.badges', 'xenforo::service-records.banners');
        $this->addToSlot(
            'service-records.trooper.actions',
            'xenforo::service-records.profile-link'
        );
        $this->addToSlot(
            'service-records.trooper.donations',
            'xenforo::service-records.donations'
        );
    }

    private function registerEventThreads(): void
    {
        Event::observe(EventThreadObserver::class);
        EventTrooper::observe(EventTrooperThreadObserver::class);
        EventGuest::observe(EventGuestThreadObserver::class);
        Trooper::observe(TrooperThemeObserver::class);

        $this->addNotificationCategory(EventForumPostNotification::CATEGORY, 'xenforo::plugin.Event Forum Post');
        $this->addNotificationCategory(ForumMentionNotification::CATEGORY, 'xenforo::plugin.Forum Mention');
        $this->addNotificationCategory(
            ForumPostCommandStaffNotification::CATEGORY,
            'xenforo::plugin.Forum Post Command Staff',
            for_command_staff: true,
        );

        $this->listen(EventPosted::class, CreateEventThread::class);
        $this->listen(EventClosed::class, ArchiveEventThread::class);
        $this->listen(EventWatchChanging::class, SyncThreadWatch::class);
        $this->listen(MessageHandled::class, SyncThreadPrefixesOnSettingsSave::class);
        $this->syncThreadPrefixesWhenEventForumsChange();

        $this->registerEventViews();
        $this->registerEventRoutes();
    }

    private function registerEventViews(): void
    {
        $this->addToSlot('events.display.discussion', 'xenforo::events.comments');
        $this->addToSlot('page.scripts', 'xenforo::scripts', when: fn (): bool => Auth::check());
        $this->addToSlot('events.display.share-buttons', 'xenforo::events.forum-post-button');
        $this->addToSlot('admin.events.form.fields', 'xenforo::admin.event-fields');
        $this->setEditorSmilies(fn (): array => array_map(
            fn (array $smiley): array => [
                'title' => $smiley['title'] ?? '',
                'code' => $smiley['smilie_text'][0] ?? '',
                'image_url' => $smiley['image_url'] ?? '',
            ],
            app(EventComments::class)->smilies(),
        ));

        $this->extendForm(PluginForms::EVENT_UPDATE,
            rules: [
                'xenforo_create_thread' => ['sometimes', 'boolean'],
                'xenforo_thread_id' => ['nullable', 'integer', 'min:1'],
                'xenforo_post_id' => ['nullable', 'integer', 'min:1'],
            ],
            saved: fn (Event $event, array $validated) => $this->saveEventThread(
                $event,
                $validated
            ),
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function saveEventThread(Event $event, array $validated): void
    {
        if (!array_key_exists('xenforo_create_thread', $validated))
        {
            return;
        }

        EventThread::store($event->id, [
            EventThread::SHOULD_CREATE_THREAD => (bool) $validated['xenforo_create_thread'],
            EventThread::THREAD_ID => $validated['xenforo_thread_id'] ?? null,
            EventThread::POST_ID => $validated['xenforo_post_id'] ?? null,
        ]);
    }

    /**
     * Kept at their old addresses and names.
     */
    private function registerEventRoutes(): void
    {
        Route::middleware(['web', 'auth', 'verified', 'check.active'])
            ->prefix('events')
            ->name('events.')
            ->group(function (): void
            {
                Route::post('/forum-reply/{event}', ForumReplyController::class)
                    ->name('forum-reply');
                Route::get('/forum-members', SearchForumMembersController::class)
                    ->middleware('throttle:60,1')
                    ->name('forum-members');
                Route::get(
                    '/forum-attachments/{attachment_id}',
                    ShowForumAttachmentController::class
                )
                    ->whereNumber('attachment_id')
                    ->middleware('signed')
                    ->name('forum-attachment');
            });

        $this->addWebhook('xenforo', WebhookController::class, 'xenforo');
        $this->addWebhook('xenforo/trooper-theme', UpdateForumTrooperThemeController::class, 'xenforo-trooper-theme');
    }

    private function registerOrganizationFields(): void
    {
        $this->addToSlot(
            'admin.organizations.update.fields',
            'xenforo::admin.organization-fields',
            fn (array $context): array => [
                'xenforo_forum' => OrganizationForum::forOrganization($context['organization']->id),
            ],
        );

        $fields = [];

        foreach (OrganizationForum::SETTINGS as $setting)
        {
            $fields['xenforo_'.$setting] = ['nullable', 'integer', 'min:1'];
        }

        $this->extendForm(PluginForms::ORGANIZATION_UPDATE,
            rules: $fields,
            saved: fn (Organization $organization, array $validated) => $this
                ->saveOrganizationForum($organization, $validated),
        );
    }

    /**
     * The Update Event Type page gets a Forum section, saved by the plugin's own route.
     */
    private function registerEventTypeForums(): void
    {
        $event_type = fn (array $context): mixed => $context['request']->route('event_type');

        $this->addToSlot(
            'admin.event-types.update.sections',
            'xenforo::admin.event-type-forum',
            data: fn (array $context): array => [
                'event_type' => $event_type($context),
                'xenforo_forum' => EventTypeForum::forEventType($event_type($context)->id),
            ],
            //  like the organization forum fields: settable before the API key is,
            //  and on a staging copy that has no key on purpose
            when: fn (array $context): bool => $event_type($context) instanceof EventType,
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function saveOrganizationForum(Organization $organization, array $validated): void
    {
        $values = [];

        foreach (OrganizationForum::SETTINGS as $setting)
        {
            if (array_key_exists('xenforo_'.$setting, $validated))
            {
                $values[$setting] = $validated['xenforo_'.$setting];
            }
        }

        if ($values !== [])
        {
            OrganizationForum::store($organization->id, $values);
        }
    }

    /**
     * Kept at their old /account/xenforo addresses and account.xenforo.* names.
     */
    private function registerAccountRoutes(): void
    {
        Route::middleware(['web', 'auth', 'redirect.denied', 'redirect.pending'])
            ->prefix('account/xenforo')
            ->name('account.xenforo.')
            ->group(function (): void
            {
                Route::get('/', AccountLinkController::class)
                    ->name('index');
                Route::get('/required', AccountLinkRequiredController::class)
                    ->name('required');
            });
    }

    /**
     * The forum's Tracker tab (add-on 1.3.0) links here.
     */
    private function registerForumEntryRoute(): void
    {
        Route::middleware('web')
            ->get('/go', EnterTrackerController::class)
            ->name('xenforo.go');
    }

    private function syncThreadPrefixesWhenEventForumsChange(): void
    {
        foreach ([OrganizationForum::class, EventTypeForum::class] as $model)
        {
            $model::saved(function (OrganizationForum|EventTypeForum $forum): void
            {
                if ($forum->wasChanged($forum::EVENT_FORUM_ID)
                    || ($forum->wasRecentlyCreated && $forum->event_forum_id !== null))
                {
                    // Not returned, so the job is dispatched inside the guard (a sync queue runs
                    // it there and then)
                    PluginGuard::attempt('queue the thread prefix check in plugin [xenforo]', function (): void
                    {
                        dispatch(new SyncForumThreadPrefixesJob(relabel: true));
                    });
                }
            });
        }
    }

    private function applySettingsToConfig(): void
    {
        foreach (self::SETTING_CONFIG as $setting => $config_key)
        {
            $value = $this->setting($setting);

            if ($value !== null && $value !== '')
            {
                config([$config_key => $setting === 'base_url' ? rtrim($value, '/') : $value]);
            }
        }
    }
}
