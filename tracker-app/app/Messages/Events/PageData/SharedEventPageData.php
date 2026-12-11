<?php

declare(strict_types=1);

namespace App\Messages\Events\PageData;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventUpload;
use App\Support\LinkPreview;
use Hyperdrive\Message;

/**
 * A shared event, or one of its photos, with the link preview chat apps and social sites show.
 *
 * The preview only holds what the Share button already makes public: the event's name, time and
 * hosting club, never its venue, contacts or roster. A draft gets the site's generic preview.
 *
 * @method static array{event: Event, link_preview: LinkPreview} call(Event $event, ?EventUpload $event_upload = null)
 */
final class SharedEventPageData extends Message
{
    public function __construct(
        private readonly Event $event,
        private readonly ?EventUpload $event_upload = null,
    ) {}

    /**
     * @return array{event: Event, link_preview: LinkPreview}
     */
    public function handle(): array
    {
        return [
            'event' => $this->event,
            'link_preview' => $this->linkPreview(),
        ];
    }

    private function linkPreview(): LinkPreview
    {
        if ($this->event->status === EventStatus::DRAFT)
        {
            return LinkPreview::forSite();
        }

        $description = __('shares.:time, hosted by :club. Members can log in for the details.', [
            'time' => $this->event->time_display,
            'club' => $this->event->organization->name,
        ]);

        $photo = $this->photo();

        if ($photo !== null)
        {
            return new LinkPreview(
                title: __('shares.Photo from :event', ['event' => $this->event->name]),
                description: $description,
                image_url: $photo->large_url,
                large_image: true,
            );
        }

        return new LinkPreview(
            title: $this->event->name,
            description: $description,
            image_url: route('shares.og-image', $this->event->organization->id),
            type: 'event',
        );
    }

    private function photo(): ?EventUpload
    {
        if ($this->event_upload === null)
        {
            return null;
        }

        $photo = $this->event->event_uploads()
            ->where(EventUpload::ID, $this->event_upload->id)
            ->first();

        return $photo?->large_url ? $photo : null;
    }
}
