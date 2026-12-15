<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Support;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use App\Plugins\PluginManifest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;

/**
 * The pages Ask may send a member to. Claude only ever picks a key from this list; the URL is
 * built here, for the signed-in trooper, so an answer can't link anywhere else.
 *
 * Notes (guide/pages.md, and guide/assistant.md in other plugins) are written for Claude and go
 * into its instructions; labels are for members.
 */
final class PageCatalogue
{
    private const MEMBER = 'member';

    private const MODERATOR = 'moderator';

    private const EVENT_CREATOR = 'event_creator';

    private const ADMINISTRATOR = 'administrator';

    /**
     * Key => [route name, label, who may open it]. What each page is for and how it's used is in
     * guide/pages.md, under the same key.
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    private static function entries(): array
    {
        return [
            'events' => ['events.list', 'Upcoming events', self::MEMBER],
            'events_calendar' => ['events.calendar', 'Event calendar', self::MEMBER],
            'events_map' => ['events.map', 'Event map', self::MEMBER],
            'events_closed' => ['events.closed', 'Past events', self::MEMBER],
            'events_cancelled' => ['events.cancelled', 'Cancelled events', self::MEMBER],
            'request_credit' => ['events.troop-correction-form', 'Request troop credit', self::MEMBER],
            'account' => ['account.index', 'My account', self::MEMBER],
            'notices' => ['account.notices', 'Notices', self::MEMBER],
            'push_notifications' => ['account.push-notifications', 'Phone notifications', self::MEMBER],
            'service_record' => ['service-records.trooper', 'My service record', self::MEMBER],
            'leaderboard' => ['service-records.leaderboard', 'Leaderboard', self::MEMBER],
            'achievements' => ['service-records.achievements', 'Achievements', self::MEMBER],
            'awards' => ['service-records.awards', 'Awards', self::MEMBER],
            'command_staff' => ['service-records.command-staff', 'Command staff members', self::MEMBER],
            'photo_gallery' => ['service-records.photo-gallery', 'Photo gallery', self::MEMBER],
            'faq' => ['faq', 'Help (FAQ)', self::MEMBER],
            'holonet' => ['plugins.holonet.index', 'HoloNet links', self::MEMBER],
            'admin_dashboard' => ['admin.dashboard', 'Command Staff', self::MODERATOR],
            'admin_create_event' => ['admin.events.create', 'Create an event', self::EVENT_CREATOR],
            'admin_events' => ['admin.events.index', 'Manage events', self::EVENT_CREATOR],
            'admin_approvals' => ['admin.troopers.approvals.index', 'Trooper approvals', self::MODERATOR],
            'admin_costume_approvals' => ['admin.troopers.costume-approvals.index', 'Costume approvals', self::MODERATOR],
            'admin_troop_verifications' => ['admin.troopers.troop-verifications.index', 'Troop verifications', self::MODERATOR],
            'admin_troopers' => ['admin.troopers.index', 'Troopers', self::MODERATOR],
            'admin_missing_credit' => ['admin.service-records.missing-credits.index', 'Missing credit', self::MODERATOR],
            'admin_request_permissions' => ['admin.troopers.permissions.create', 'Request permissions', self::MODERATOR],
            'admin_notices' => ['admin.notices.index', 'Manage notices', self::MODERATOR],
            'admin_awards' => ['admin.awards.index', 'Manage awards', self::MODERATOR],
            'admin_reports' => ['admin.reports.index', 'Reports', self::MODERATOR],
            'admin_permission_approvals' => ['admin.troopers.permissions.approvals.index', 'Permission approvals', self::ADMINISTRATOR],
            'admin_costumes' => ['admin.costumes.index', 'Costumes', self::ADMINISTRATOR],
            'admin_faq' => ['admin.faq.index', 'Edit the FAQ', self::ADMINISTRATOR],
            'admin_event_types' => ['admin.event-types.index', 'Event types', self::ADMINISTRATOR],
        ];
    }

    /**
     * Pages this trooper may open, keyed by page key, with the notes on each that their access
     * lets them see: the tracker's own pages, then pages enabled plugins describe.
     *
     * @return array<string, array{label: string, notes: string, url: string, route: string}>
     */
    public static function for(Trooper $trooper): array
    {
        $pages = [];

        foreach (self::corePages() + self::pluginPages() as $key => $page)
        {
            [$route, $query] = array_pad(explode('?', $page['route'], 2), 2, '');

            if (!Route::has($route) || !self::allows($trooper, $page['who']))
            {
                continue;
            }

            parse_str($query, $parameters);
            $sections = array_filter(
                $page['notes'],
                fn (string $role): bool => self::allows($trooper, $role),
                ARRAY_FILTER_USE_KEY,
            );

            $pages[$key] = [
                'label' => $page['label'],
                'notes' => implode("\n\n", $sections),
                'url' => self::url($route, $parameters, $trooper),
                'route' => $route,
            ];
        }

        return $pages;
    }

    /**
     * The page a member asked from, by the path the drawer sends: the catalogue page itself, or
     * for a deeper page (an event's page, a tab of My account, an event's edit page) the page it
     * is reached from: the group's list (admin.events.index for admin.events.edit), or else the
     * first page whose route is in the same group (events.list for events.display). Null for a
     * path that is no page, or none of the trooper's pages.
     *
     * @param  array<string, array{label: string, notes: string, url: string, route: string}>  $pages
     * @return array{key: string, is_exact: bool}|null
     */
    public static function forPath(array $pages, string $path): ?array
    {
        $route = self::routeName($path);

        if ($route === null)
        {
            return null;
        }

        $group = Str::contains($route, '.') ? self::group($route) : null;
        $matchers = [
            fn (string $candidate): bool => $candidate === $route,
            fn (string $candidate): bool => $candidate === "{$group}.index",
            fn (string $candidate): bool => $group !== null && self::group($candidate) === $group,
        ];

        foreach ($matchers as $pass => $matches)
        {
            foreach ($pages as $key => $page)
            {
                if ($matches($page['route']))
                {
                    return ['key' => $key, 'is_exact' => $pass === 0];
                }
            }
        }

        return null;
    }

    private static function routeName(string $path): ?string
    {
        try
        {
            return Route::getRoutes()->match(Request::create($path))->getName();
        }
        catch (Throwable)
        {
            return null;
        }
    }

    private static function group(string $route): string
    {
        return Str::beforeLast($route, '.');
    }

    /**
     * @return array<string, array{route: string, label: string, who: string, notes: array<string, string>}>
     */
    private static function corePages(): array
    {
        $notes = self::parse(self::read(dirname(__DIR__, 2).'/guide/pages.md'));
        $pages = [];

        foreach (self::entries() as $key => [$route, $label, $who])
        {
            $pages[$key] = [
                'route' => $route,
                'label' => __('assistant::pages.'.$label),
                'who' => $who,
                'notes' => $notes[$key]['notes'] ?? [],
            ];
        }

        return $pages;
    }

    /**
     * Pages from enabled plugins' guide/assistant.md, where each page starts with "route:",
     * "label:" and "who:" lines, and ":setting" in the text is the plugin's setting (secrets
     * aside). Labels are translated from the plugin's lang/<locale>/plugin.php.
     *
     * @return array<string, array{route: string, label: string, who: string, notes: array<string, string>}>
     */
    private static function pluginPages(): array
    {
        $plugins = app(PluginManager::class);
        $pages = [];

        foreach ($plugins->enabled() as $slug => $manifest)
        {
            $file = $manifest->path.'/guide/assistant.md';

            if ($slug === 'assistant' || !is_file($file))
            {
                continue;
            }

            $markdown = self::withSettings(self::read($file), $manifest, $plugins->settings($slug));

            foreach (self::parse($markdown) as $key => $page)
            {
                $pages[$key] = [
                    'route' => $page['meta']['route'] ?? '',
                    'label' => $manifest->translate($page['meta']['label'] ?? $key),
                    'who' => $page['meta']['who'] ?? self::MEMBER,
                    'notes' => $page['notes'],
                ];
            }
        }

        return $pages;
    }

    /**
     * Markdown as page key => its leading "name: value" lines and its notes by role. Text before
     * a page's first "### role" heading is for everyone who can open the page.
     *
     * @return array<string, array{meta: array<string, string>, notes: array<string, string>}>
     */
    private static function parse(string $markdown): array
    {
        $pages = [];

        foreach (array_slice(preg_split('/^## /m', $markdown) ?: [], 1) as $page)
        {
            $parts = preg_split('/^### (\w+)\s*$/m', $page, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
            [$key, $text] = array_pad(explode("\n", (string) array_shift($parts), 2), 2, '');
            $text = ltrim($text);
            $meta = [];

            while (preg_match('/\A(route|label|who): *(.+?)\s*\n/', $text, $line) === 1)
            {
                $meta[$line[1]] = $line[2];
                $text = substr($text, strlen($line[0]));
            }

            $notes = [self::MEMBER => trim($text)];

            foreach (array_chunk($parts, 2) as [$role, $role_text])
            {
                $notes[$role] = trim($role_text);
            }

            $pages[trim($key)] = ['meta' => $meta, 'notes' => array_filter($notes)];
        }

        return $pages;
    }

    private static function read(string $file): string
    {
        return (string) preg_replace('/<!--.*?-->/s', '', (string) file_get_contents($file));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private static function withSettings(string $markdown, PluginManifest $manifest, array $settings): string
    {
        $values = [];

        foreach ($manifest->settings as $setting)
        {
            if ($setting->type !== 'secret' && is_scalar($settings[$setting->key] ?? null))
            {
                $values[':'.$setting->key] = (string) $settings[$setting->key];
            }
        }

        return strtr($markdown, $values);
    }

    private static function allows(Trooper $trooper, string $who): bool
    {
        return match ($who)
        {
            self::MEMBER => true,
            self::MODERATOR => $trooper->is_administrator || $trooper->is_moderator,
            self::EVENT_CREATOR => $trooper->is_administrator || $trooper->is_moderator
                || $trooper->is_event_coordinator,
            self::ADMINISTRATOR => $trooper->is_administrator,
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private static function url(string $route, array $parameters, Trooper $trooper): string
    {
        if ($route === 'service-records.trooper')
        {
            $parameters['trooper'] = $trooper->id;
        }

        return route($route, $parameters);
    }
}
