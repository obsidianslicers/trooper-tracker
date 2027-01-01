<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\Emoji;
use App\Enums\EventTrooperStatus;
use App\Models\Costume;
use App\Models\Event;
use App\Models\EventGuest;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Services\ForumThreadMessageService;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Support\ForumBBCodeHelper;

class ForumThreadMessageServiceTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    public function test_build_thread_message_includes_title_cased_roster_statuses(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->create();

        $shift = EventShift::factory()
            ->forEvent($event)
            ->create();

        $trooper = Trooper::factory()
            ->withDisplayName('TK-421')
            ->withLegalName('Jane Doe')
            ->create();

        $costume = Costume::factory()
            ->withName('Shadow Trooper')
            ->create();

        EventTrooper::factory()
            ->forEventShift($shift)
            ->forTrooper($trooper)
            ->withCostume($costume)
            ->state([
                EventTrooper::IS_HANDLER => false,
                EventTrooper::STATUS => EventTrooperStatus::STAND_BY,
                EventTrooper::SIGNED_UP_AT => now(),
            ])
            ->create();

        $subject = new ForumThreadMessageService;

        $result = $subject->buildThreadMessage($event);

        $this->assertStringContainsString('[b]'.ForumBBCodeHelper::emoji(Emoji::GROUP, 28).' Event Roster[/b]', $result);
        $this->assertStringContainsString('[tr][td]Jane Doe (TK-421)[/td][td]Shadow Trooper[/td][td][i]Stand By[/i][/td][/tr]', $result);
        $this->assertStringContainsString('[url="'.url('/events/details/'.$event->id).'"]', $result);
    }

    public function test_build_thread_message_lists_guests_after_the_roster_not_in_it(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->create();

        $shift = EventShift::factory()
            ->forEvent($event)
            ->create();

        $trooper = Trooper::factory()
            ->withDisplayName('TK-421')->withLegalName('Jane Doe')
            ->create();

        EventTrooper::factory()->forEventShift($shift)->forTrooper($trooper)->asGoing()->create();
        EventGuest::factory()->forEventShift($shift)->forTrooper($trooper)->withName('Leia Organa')->asGoing()->create();

        $result = (new ForumThreadMessageService)->buildThreadMessage($event);

        $roster_end = strpos($result, '[/table]', strpos($result, 'Event Roster'));
        $guests_heading = strpos($result, '[b]'.ForumBBCodeHelper::emoji(Emoji::TICKET, 28).' Guests[/b]');

        $this->assertNotFalse($guests_heading);
        $this->assertLessThan($guests_heading, $roster_end);
        $this->assertGreaterThan($guests_heading, strpos($result, '[tr][td]Leia Organa[/td][td]Jane Doe (TK-421)[/td][td][i]Going[/i][/td][/tr]'));
    }

    public function test_build_thread_message_leaves_the_roster_to_the_live_event_box(): void
    {
        $event = Event::factory()->forForumBbcodeTemplate()->create();
        $shift = EventShift::factory()->forEvent($event)->create();
        $trooper = Trooper::factory()->withDisplayName('TK-421')->withLegalName('Jane Doe')->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($trooper)->asGoing()->create();

        $result = (new ForumThreadMessageService($this->forumShowsEventBox(true)))->buildThreadMessage($event);

        $this->assertStringStartsWith("[TROOPTRACKER={$event->id}][/TROOPTRACKER]\n\n", $result);
        $this->assertStringContainsString($event->name, $result);
        $this->assertStringNotContainsString('Event Roster', $result);
        $this->assertStringNotContainsString('Jane Doe', $result);
    }

    public function test_build_thread_message_keeps_the_roster_when_the_forum_has_no_event_box(): void
    {
        $event = Event::factory()->forForumBbcodeTemplate()->create();

        $result = (new ForumThreadMessageService($this->forumShowsEventBox(false)))->buildThreadMessage($event);

        $this->assertStringNotContainsString('[TROOPTRACKER', $result);
        $this->assertStringContainsString('Event Roster', $result);
    }

    public function test_build_thread_message_keeps_the_full_text_for_a_thread_posted_before_the_box(): void
    {
        $event = Event::factory()->forForumBbcodeTemplate()->create();

        $result = (new ForumThreadMessageService($this->forumShowsEventBox(true)))->buildThreadMessage($event, false);

        $this->assertStringNotContainsString('[TROOPTRACKER', $result);
        $this->assertStringContainsString('Organizer Comments', $result);
    }

    private function forumShowsEventBox(bool $shows): XenforoService
    {
        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('forum_shows_live_event_box')->andReturn($shows);

        return $xenforo;
    }
}
