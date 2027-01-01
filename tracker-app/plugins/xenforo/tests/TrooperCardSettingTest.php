<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\OauthLogin;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Auth\XenforoLoginProvider;
use TroopTracker\Plugins\Xenforo\Http\Controllers\UpdateTrooperCardController;
use TroopTracker\Plugins\Xenforo\Models\TrooperForumSetting;

/**
 * @see UpdateTrooperCardController
 */
class TrooperCardSettingTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        Route::getRoutes()->refreshNameLookups();
        config(['plugins.xenforo.forum_key' => 'read-key']);
    }

    private function linkedTrooper(): Trooper
    {
        $trooper = Trooper::factory()->asActive()->create();
        OauthLogin::create([
            OauthLogin::TROOPER_ID => $trooper->id,
            OauthLogin::PROVIDER => XenforoLoginProvider::KEY,
            OauthLogin::PROVIDER_ID => '55',
        ]);

        return $trooper;
    }

    public function test_a_linked_trooper_can_hide_and_show_their_card(): void
    {
        $trooper = $this->linkedTrooper();

        $this->actingAs($trooper)->get(route('account.xenforo.index'))
            ->assertOk()
            ->assertSeeText('Show my trooper card under my forum posts');

        $this->actingAs($trooper)->post(route('account.xenforo.card.update'), ['show_card' => '0'])
            ->assertRedirect(route('account.xenforo.index'));
        $this->assertTrue(TrooperForumSetting::cardHidden($trooper->id));

        $this->actingAs($trooper)->post(route('account.xenforo.card.update'), ['show_card' => '1']);
        $this->assertFalse(TrooperForumSetting::cardHidden($trooper->id));
    }

    public function test_the_card_choice_is_not_offered_without_the_forum_read_key(): void
    {
        config(['plugins.xenforo.forum_key' => null]);

        $this->actingAs($this->linkedTrooper())->get(route('account.xenforo.index'))
            ->assertOk()
            ->assertDontSeeText('Show my trooper card under my forum posts');
    }
}
