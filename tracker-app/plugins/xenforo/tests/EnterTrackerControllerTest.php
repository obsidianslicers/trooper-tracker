<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Http\Controllers\EnterTrackerController;

/**
 * @see EnterTrackerController
 */
class EnterTrackerControllerTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    public function test_invoke_takes_a_signed_in_trooper_straight_to_the_page_asked_for(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();

        $response = $this->actingAs($trooper)->get('/go?to=/events');

        $response->assertRedirect('/events');
    }

    public function test_invoke_signs_a_visitor_in_with_the_forum_and_remembers_the_page(): void
    {
        $response = $this->get('/go?to=/events/calendar');

        $response->assertRedirect(route('auth.oauth-redirect', ['provider' => 'xenforo']));
        $response->assertSessionHas('url.intended', url('/events/calendar'));
    }

    public function test_invoke_goes_to_the_home_page_when_no_page_is_asked_for(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();

        $this->actingAs($trooper)->get('/go')->assertRedirect('/');
    }

    #[DataProvider('offSitePaths')]
    public function test_invoke_never_sends_anyone_to_another_site(string $to): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();

        $this->actingAs($trooper)->get('/go?to='.urlencode($to))->assertRedirect('/');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function offSitePaths(): array
    {
        return [
            'full url' => ['https://evil.example.com/'],
            'protocol relative' => ['//evil.example.com/'],
            'backslash' => ['/\\evil.example.com/'],
            'no leading slash' => ['evil.example.com'],
            'newline' => ["/events\r\nLocation: https://evil.example.com"],
        ];
    }
}
