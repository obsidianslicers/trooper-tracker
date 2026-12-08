<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use App\Enums\MembershipStatus;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use TroopTracker\Plugins\Wrapped\Messages\Commands\NotifyTroopersOfWrapped;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;
use TroopTracker\Plugins\Wrapped\Notifications\WrappedReadyNotification;

class NotifyTroopersOfWrappedTest extends TestCase
{
    use RefreshDatabase;
    use UsesWrappedPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->enableWrapped();
    }

    public function test_tells_each_trooper_with_troops_once(): void
    {
        $this->travelTo('2026-12-08 10:00');
        $trooper = Trooper::factory()->asMember()->create();
        $this->troop($trooper, '2026-05-01 10:00');
        Trooper::factory()->asMember()->create();

        $this->assertSame(1, NotifyTroopersOfWrapped::call(year: 2026));
        $this->assertSame(0, NotifyTroopersOfWrapped::call(year: 2026));

        Notification::assertSentToTimes($trooper, WrappedReadyNotification::class, 1);
        Notification::assertSentTo(
            $trooper,
            fn (WrappedReadyNotification $n): bool => $n->year === 2026 && $n->troops === 1,
        );
        $this->assertNotNull(Wrapped::sole()->notified_at);
    }

    public function test_waits_for_the_opening_day(): void
    {
        $this->travelTo('2026-11-30 10:00');
        $this->troop(Trooper::factory()->asMember()->create(), '2026-05-01 10:00');

        $this->assertSame(0, NotifyTroopersOfWrapped::call(year: 2026));
        Notification::assertNothingSent();
    }

    public function test_skips_former_members_and_respects_the_setting(): void
    {
        $this->travelTo('2026-12-08 10:00');
        $departed = Trooper::factory()->asMember()
            ->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::DEPARTED]);
        $this->troop($departed, '2026-05-01 10:00');

        $this->assertSame(0, NotifyTroopersOfWrapped::call(year: 2026));

        $this->enableWrapped(['notify' => false]);
        $this->troop(Trooper::factory()->asMember()->create(), '2026-05-01 10:00');
        $this->assertSame(0, NotifyTroopersOfWrapped::call(year: 2026));
        Notification::assertNothingSent();
        $this->assertSame(1, Wrapped::whereNull(Wrapped::NOTIFIED_AT)->count());
    }

    public function test_the_notification_links_to_the_year(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $message = (new WrappedReadyNotification(2026, 12))->toArray($trooper);

        $this->assertSame('/plugins/wrapped/2026', $message['url']);
        $this->assertSame('Your 2026 Wrapped is ready', $message['title']);
        $this->assertStringContainsString('12 troops', $message['body']);
    }
}
