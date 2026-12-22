<?php

declare(strict_types=1);

namespace App\Messages\Troopers\Commands;

use App\Enums\TrooperTheme;
use App\Models\Trooper;
use Hyperdrive\Message;

/**
 * Command message for a trooper updating their own profile, which also counts as checking it
 * (see ConfirmTrooperDetails).
 *
 * @method static void call(Trooper $trooper, string $legal_name, string $display_name, TrooperTheme $theme, string|null $locale, string|null $phone, int|null $display_costume_id, string|null $home_country_code = null, string|null $home_postal_code = null)
 */
final class UpdateTrooperProfile extends Message
{
    public function __construct(
        private readonly Trooper $trooper,
        private readonly string $legal_name,
        private readonly string $display_name,
        private readonly TrooperTheme $theme,
        private readonly ?string $locale,
        private readonly ?string $phone,
        private readonly ?int $display_costume_id,
        private readonly ?string $home_country_code = null,
        private readonly ?string $home_postal_code = null,
    ) {}

    /**
     * Execute the command to update trooper profile.
     *
     * @return null
     */
    public function handle(): void
    {
        $this->trooper->legal_name = $this->legal_name;
        $this->trooper->display_name = $this->display_name;
        $this->trooper->theme = $this->theme;
        $this->trooper->locale = $this->locale;
        $this->trooper->phone = $this->phone;
        $this->trooper->display_costume_id = $this->display_costume_id;
        $this->trooper->home_country_code = $this->home_country_code;
        $this->trooper->home_postal_code = $this->home_postal_code;
        $this->trooper->setup_completed_at ??= now();

        $this->trooper->save();
    }
}
