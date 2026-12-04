<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Threads;

use App\Models\Event;
use App\Models\OauthLogin;
use App\Models\Trooper;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * What the event page's Forum Comments section shows.
 */
final class EventComments
{
    /**
     * @var array<int, array<string, mixed>>|null
     */
    private ?array $smilies = null;

    public function __construct(private readonly XenforoService $xenforo) {}

    public function thread(Event $event): ?EventThread
    {
        return XenforoService::isConfigured()
            ? EventThread::linked($event->id)
            : null;
    }

    /**
     * Replies in the event's thread, leaving out its first post (the event itself). Each post carries the
     * poster's real name (`legal_name`) when the tracker knows who they are, for the hover on their avatar
     * and username.
     *
     * @return array<int, array<string, mixed>>
     */
    public function posts(?EventThread $thread): array
    {
        if ($thread === null || !$thread->hasFirstPost())
        {
            return [];
        }

        $posts = $this->xenforo->get_thread_posts(
            (int) $thread->thread_id,
            exclude_post_id: (int) $thread->post_id,
            per_page: 50,
            max_pages: 20,
        );

        $legal_names = $this->legalNames(array_column($posts, 'user_id'));

        return array_map(
            static fn (array $post): array => $post + ['legal_name' => $legal_names[$post['user_id'] ?? 0] ?? null],
            $posts,
        );
    }

    /**
     * @param  array<int, mixed>  $forum_user_ids
     * @return array<int, string> real names keyed by forum user id
     */
    private function legalNames(array $forum_user_ids): array
    {
        $forum_user_ids = array_values(array_unique(array_filter(array_map('intval', $forum_user_ids))));

        if ($forum_user_ids === [])
        {
            return [];
        }

        $trooper_ids = OauthLogin::query()
            ->where(OauthLogin::PROVIDER, 'xenforo')
            ->whereIn(OauthLogin::PROVIDER_ID, $forum_user_ids)
            ->pluck(OauthLogin::TROOPER_ID, OauthLogin::PROVIDER_ID);

        $names = Trooper::query()->whereIn('id', $trooper_ids->values())->pluck('legal_name', 'id');

        return $trooper_ids
            ->mapWithKeys(fn ($trooper_id, $provider_id) => [(int) $provider_id => $names[$trooper_id] ?? null])
            ->filter(fn (?string $name): bool => $name !== null && trim($name) !== '')
            ->all();
    }

    /**
     * The forum's smilies, for the reply box and the event comments editor.
     *
     * @return array<int, array<string, mixed>>
     */
    public function smilies(): array
    {
        if (!XenforoService::isConfigured())
        {
            return [];
        }

        return $this->smilies ??= $this->xenforo->get_smilies();
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('plugins.xenforo.base_url', ''), '/');
    }
}
