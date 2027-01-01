<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Http\Controllers\SearchForumMembersController;

/**
 * @see SearchForumMembersController
 */
class SearchForumMembersTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        config(['plugins.xenforo.base_url' => 'https://xf.test', 'plugins.xenforo.api_key' => 'key']);
    }

    public function test_suggests_forum_members_by_username_with_their_name_and_avatar(): void
    {
        Http::fake(['https://xf.test/api/users/find-name*' => Http::response([
            'exact' => ['username' => 'TK-421', 'custom_fields' => ['fullname' => 'Jane Doe'], 'avatar_urls' => ['s' => 'https://xf.test/a.jpg']],
            'recommendations' => [
                ['username' => 'TK-4210', 'custom_fields' => [], 'avatar_urls' => ['s' => null]],
                ['username' => 'Banned', 'is_banned' => true],
            ],
        ])]);

        $this->actingAs(Trooper::factory()->asActive()->withVerifiedEmail()->create())
            ->getJson(route('events.forum-members', ['q' => 'TK-42']))
            ->assertOk()
            ->assertExactJson(['members' => [
                ['username' => 'TK-421', 'name' => 'Jane Doe', 'avatar_url' => 'https://xf.test/a.jpg'],
                ['username' => 'TK-4210', 'name' => null, 'avatar_url' => null],
            ]]);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'username=TK-42'));
    }

    public function test_needs_two_letters_and_a_signed_in_trooper(): void
    {
        Http::fake();

        $this->getJson(route('events.forum-members', ['q' => 'TK']))->assertUnauthorized();
        $this->actingAs(Trooper::factory()->asActive()->withVerifiedEmail()->create())
            ->getJson(route('events.forum-members', ['q' => 'T']))
            ->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_an_unreachable_forum_suggests_no_one(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->actingAs(Trooper::factory()->asActive()->withVerifiedEmail()->create())
            ->getJson(route('events.forum-members', ['q' => 'Jane']))
            ->assertOk()
            ->assertExactJson(['members' => []]);
    }
}
