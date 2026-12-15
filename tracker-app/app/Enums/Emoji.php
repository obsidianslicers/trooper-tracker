<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The tracker's own drawn emoji (public/img/emoji), used instead of Unicode emoji so they look
 * the same on every device. Svelte shows them with `$lib/components/ui/Emoji.svelte`, Blade and
 * emails with `<x-emoji>`, and plugins with imageUrl().
 */
enum Emoji: string
{
    case BOLT_LEFT = 'bolt-left';
    case BOLT_RIGHT = 'bolt-right';
    case CALENDAR = 'calendar';
    case DANGER = 'danger';
    case GROUP = 'group';
    case HEART = 'heart';
    case INFO = 'info';
    case LINK = 'link';
    case MEGAPHONE = 'megaphone';
    case PIN = 'pin';
    case SUCCESS = 'success';
    case TARGET = 'target';
    case TICKET = 'ticket';
    case TROPHY = 'trophy';
    case WARNING = 'warning';

    /**
     * The SVG, for pages in a browser.
     */
    public function url(): string
    {
        return asset('img/emoji/'.$this->value.'.svg');
    }

    /**
     * The PNG, for places that can't show an SVG: emails and other sites such as the forum.
     */
    public function imageUrl(): string
    {
        return asset('img/emoji/'.$this->value.'.png');
    }
}
