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

        $legal_names = $this->legalNames($posts);

        return array_map(
            static fn (array $post): array => $post + ['legal_name' => $legal_names[$post['post_id'] ?? 0] ?? null],
            $posts,
        );
    }

    /**
     * A poster is the trooper their forum profile's `trackerid` field names (the user sync writes it), or
     * else the trooper whose XenForo login is theirs.
     *
     * @param  array<int, array<string, mixed>>  $posts
     * @return array<int, string> real names keyed by post id
     */
    private function legalNames(array $posts): array
    {
        $forum_user_ids = array_values(array_unique(array_filter(array_map('intval', array_column($posts, 'user_id')))));

        $linked = $forum_user_ids === []
            ? collect()
            : OauthLogin::query()
                ->where(OauthLogin::PROVIDER, 'xenforo')
                ->whereIn(OauthLogin::PROVIDER_ID, $forum_user_ids)
                ->pluck(OauthLogin::TROOPER_ID, OauthLogin::PROVIDER_ID);

        $trooper_ids = [];
        foreach ($posts as $post)
        {
            $trooper_ids[$post['post_id'] ?? 0] = ($post['tracker_id'] ?? null) ?: $linked[$post['user_id'] ?? 0] ?? null;
        }

        $names = Trooper::query()->whereIn('id', array_filter($trooper_ids))->pluck('legal_name', 'id');

        return collect($trooper_ids)
            ->map(fn ($trooper_id) => $trooper_id === null ? null : $names[$trooper_id] ?? null)
            ->filter(fn (?string $name): bool => $name !== null && trim($name) !== '')
            ->all();
    }

    /**
     * Replies post as the trooper's own forum account, so only a trooper with one may reply.
     */
    public function canReply(?int $trooper_id): bool
    {
        return $this->xenforo->resolve_user_id_for_trooper($trooper_id) !== null;
    }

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
