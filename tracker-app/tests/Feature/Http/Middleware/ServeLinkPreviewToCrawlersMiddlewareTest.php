<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Middleware;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServeLinkPreviewToCrawlersMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private const DISCORD = 'Mozilla/5.0 (compatible; Discordbot/2.0; +https://discordapp.com)';

    private const IMESSAGE = 'Mozilla/5.0 (Macintosh) facebookexternalhit/1.1 Facebot Twitterbot/1.0';

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0 Safari/537.36';

    public function test_crawler_gets_the_event_preview_instead_of_the_login_redirect(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::OPEN,
            'venue_address' => '123 Hidden Lane',
        ]);

        $response = $this->withHeader('User-Agent', self::DISCORD)
            ->get(route('events.display', $event));

        $response->assertOk();
        $response->assertSee('<meta property="og:title"', false);
        $response->assertSee('content="'.e($event->name).'"', false);
        $response->assertSee(e($event->organization->name), false);
        $response->assertDontSee('123 Hidden Lane');
    }

    public function test_imessage_user_agent_counts_as_a_crawler(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::OPEN]);

        $this->withHeader('User-Agent', self::IMESSAGE)
            ->get(route('events.display', $event))
            ->assertOk()
            ->assertViewIs('pages.shares.event');
    }

    public function test_crawler_gets_the_generic_preview_for_a_draft_event(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::DRAFT, 'name' => 'Draft Troop']);

        $response = $this->withHeader('User-Agent', self::DISCORD)
            ->get(route('events.display', $event));

        $response->assertOk();
        $response->assertDontSee('Draft Troop');
    }

    public function test_crawler_is_sent_to_login_for_a_missing_event(): void
    {
        $this->withHeader('User-Agent', self::DISCORD)
            ->get(route('events.display', ['event' => 999999]))
            ->assertRedirect(route('auth.login'));
    }

    public function test_people_are_still_sent_to_login(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::OPEN]);

        $this->withHeader('User-Agent', self::BROWSER)
            ->get(route('events.display', $event))
            ->assertRedirect(route('auth.login'));
    }

    public function test_crawler_is_still_sent_to_login_for_other_members_only_pages(): void
    {
        $trooper = Trooper::factory()->create();

        $this->withHeader('User-Agent', self::DISCORD)
            ->get(route('service-records.trooper', $trooper))
            ->assertRedirect(route('auth.login'));
    }

    public function test_logged_in_member_with_a_crawler_like_agent_sees_the_real_page(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = Event::factory()->create(['status' => EventStatus::OPEN]);

        $this->actingAs($trooper)
            ->withHeader('User-Agent', self::DISCORD)
            ->get(route('events.display', $event))
            ->assertOk()
            ->assertDontSee(__('shares.This page is for members only. Please log in to view full details.'));
    }
}
