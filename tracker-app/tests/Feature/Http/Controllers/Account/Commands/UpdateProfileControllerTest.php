<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Account\Commands;

use App\Enums\TrooperTheme;
use App\Models\PostalCode;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UpdateProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoke_updates_profile_and_renders_account_index(): void
    {
        $trooper = Trooper::factory()->asActive()->create([
            Trooper::LEGAL_NAME => 'Old Legal Name',
            Trooper::DISPLAY_NAME => 'Old Display Name',
            Trooper::THEME => TrooperTheme::STORMTROOPER,
            Trooper::PHONE => '555-0000',
            Trooper::DISPLAY_COSTUME_ID => null,
        ]);

        $payload = [
            Trooper::LEGAL_NAME => 'Updated Legal Name',
            Trooper::DISPLAY_NAME => 'Updated Display Name',
            Trooper::THEME => TrooperTheme::STORMTROOPER->value,
            Trooper::PHONE => '(555) 123-4567',
            Trooper::DISPLAY_COSTUME_ID => null,
        ];

        $response = $this->actingAs($trooper)->post(route('account.update-profile'), $payload);

        $trooper->refresh();

        $response->assertOk();
        $response->assertViewIs('layouts.inertia');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('account/Index')
            ->has('flash.success')
        );

        $this->assertSame('Updated Legal Name', $trooper->legal_name);
        $this->assertSame('Updated Display Name', $trooper->display_name);
        $this->assertSame(TrooperTheme::STORMTROOPER, $trooper->theme);
        $this->assertSame('555-123-4567', $trooper->phone);
        $this->assertNull($trooper->display_costume_id);
    }

    public function test_invoke_saves_a_home_postal_code_in_the_garrisons_only_country(): void
    {
        config(['tracker.postal_code_countries' => ['GB']]);
        PostalCode::factory()->at('GB', 'SW1A', 51.50, -0.14)->create();
        $trooper = Trooper::factory()->asActive()->create();

        $this->actingAs($trooper)
            ->post(route('account.update-profile'), $this->profile($trooper, ['home_postal_code' => ' sw1a  1aa ']))
            ->assertSessionHasNoErrors();

        $trooper->refresh();
        $this->assertSame('GB', $trooper->home_country_code);
        $this->assertSame('SW1A 1AA', $trooper->home_postal_code);
    }

    public function test_invoke_asks_for_the_country_when_the_garrison_has_several(): void
    {
        config(['tracker.postal_code_countries' => ['GB', 'IE']]);
        PostalCode::factory()->at('IE', 'D02', 53.34, -6.26)->create();
        $trooper = Trooper::factory()->asActive()->create();

        $this->actingAs($trooper)
            ->post(route('account.update-profile'), $this->profile($trooper, ['home_postal_code' => 'D02 X285']))
            ->assertSessionHasErrors('home_country_code');

        $this->actingAs($trooper)
            ->post(route('account.update-profile'), $this->profile($trooper, [
                'home_country_code' => 'GB',
                'home_postal_code' => 'D02 X285',
            ]))
            ->assertSessionHasErrors('home_postal_code');

        $this->actingAs($trooper)
            ->post(route('account.update-profile'), $this->profile($trooper, [
                'home_country_code' => 'IE',
                'home_postal_code' => 'D02 X285',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('IE', $trooper->refresh()->home_country_code);
    }

    public function test_invoke_clears_the_home_postal_code_when_left_blank(): void
    {
        $trooper = Trooper::factory()->asActive()->create([
            Trooper::HOME_COUNTRY_CODE => 'US',
            Trooper::HOME_POSTAL_CODE => '33602',
        ]);

        $this->actingAs($trooper)
            ->post(route('account.update-profile'), $this->profile($trooper, [
                'home_country_code' => 'US',
                'home_postal_code' => '',
            ]))
            ->assertSessionHasNoErrors();

        $trooper->refresh();
        $this->assertNull($trooper->home_country_code);
        $this->assertNull($trooper->home_postal_code);
    }

    public function test_invoke_includes_warning_flash_when_theme_changes(): void
    {
        $trooper = Trooper::factory()->asActive()->create([
            Trooper::THEME => TrooperTheme::STORMTROOPER,
        ]);

        $response = $this->actingAs($trooper)->post(route('account.update-profile'), [
            Trooper::LEGAL_NAME => $trooper->legal_name,
            Trooper::DISPLAY_NAME => $trooper->display_name,
            Trooper::THEME => TrooperTheme::SITH->value,
            Trooper::PHONE => $trooper->phone,
            Trooper::DISPLAY_COSTUME_ID => null,
        ]);

        $trooper->refresh();

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('account/Index')
            ->has('flash.success')
            ->has('flash.warning')
        );

        $this->assertSame(TrooperTheme::SITH, $trooper->theme);
    }

    public function test_invoke_redirects_guest_to_login(): void
    {
        $response = $this->post(route('account.update-profile'), [
            Trooper::LEGAL_NAME => 'Guest Name',
            Trooper::DISPLAY_NAME => 'Guest Display',
            Trooper::THEME => TrooperTheme::REBEL->value,
            Trooper::PHONE => null,
            Trooper::DISPLAY_COSTUME_ID => null,
        ]);

        $response->assertRedirect(route('auth.login'));
    }

    public function test_invoke_saves_language_and_answers_in_it(): void
    {
        config(['tracker.locales' => ['en' => 'English', 'de' => 'Deutsch']]);
        $trooper = Trooper::factory()->asActive()->create([Trooper::THEME => TrooperTheme::STORMTROOPER]);

        $response = $this->actingAs($trooper)->post(route('account.update-profile'), [
            Trooper::LEGAL_NAME => $trooper->legal_name,
            Trooper::DISPLAY_NAME => $trooper->display_name,
            Trooper::THEME => TrooperTheme::STORMTROOPER->value,
            Trooper::LOCALE => 'de',
        ]);

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('i18n.locale', 'de'));
        $this->assertSame('de', $trooper->refresh()->locale);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function profile(Trooper $trooper, array $overrides): array
    {
        return $overrides + [
            Trooper::LEGAL_NAME => $trooper->legal_name,
            Trooper::DISPLAY_NAME => $trooper->display_name,
            Trooper::THEME => TrooperTheme::STORMTROOPER->value,
        ];
    }
}
