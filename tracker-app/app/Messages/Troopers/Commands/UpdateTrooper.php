<?php

declare(strict_types=1);

namespace App\Messages\Troopers\Commands;

use App\Models\Trooper;
use Hyperdrive\Message;

/**
 * Command to update trooper profile information with validated data.
 *
 * @method static void call(Trooper $trooper, array $valid_data)
 */
final class UpdateTrooper extends Message
{
    /**
     * Create a new command instance.
     *
     * @param  Trooper  $trooper  The trooper to update
     * @param  array<string, mixed>  $valid_data  Validated attributes to update on the trooper
     */
    public function __construct(
        private readonly Trooper $trooper,
        private readonly array $valid_data) {}

    /**
     * Execute the command to update trooper profile.
     *
     * @return null
     */
    public function handle(): void
    {
        $this->trooper->fill($this->valid_data);
        $this->trooper->save();
    }
}
