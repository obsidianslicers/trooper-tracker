<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Commands;

use Hyperdrive\Contracts\Actor;
use Hyperdrive\Message;
use TroopTracker\Plugins\Xenforo\Models\TrooperForumSetting;

/**
 * Shows or hides the signed-in trooper's card under their forum posts.
 *
 * @method static void call(bool $show_card)
 */
final class UpdateTrooperForumCard extends Message
{
    public function __construct(private readonly bool $show_card, private readonly Actor $actor) {}

    public function handle(): void
    {
        TrooperForumSetting::query()->updateOrCreate(
            [TrooperForumSetting::TROOPER_ID => $this->actor->id],
            [TrooperForumSetting::IS_CARD_HIDDEN => !$this->show_card],
        );
    }
}
