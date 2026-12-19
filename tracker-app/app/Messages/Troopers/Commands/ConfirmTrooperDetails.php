<?php

declare(strict_types=1);

namespace App\Messages\Troopers\Commands;

use App\Models\Trooper;
use Hyperdrive\Message;

/**
 * Records that an imported trooper has checked the details brought over from the old tracker.
 *
 * @method static void call(Trooper $trooper)
 */
final class ConfirmTrooperDetails extends Message
{
    public function __construct(private readonly Trooper $trooper) {}

    public function handle(): void
    {
        $this->trooper->setup_completed_at ??= now();
        $this->trooper->save();
    }
}
