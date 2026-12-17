<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use TroopTracker\Plugins\Assistant\Enums\AskOutcome;
use TroopTracker\Plugins\Assistant\Messages\Commands\AskAssistant;
use TroopTracker\Plugins\Assistant\Support\AssistantTools;

/**
 * Ask with the "use_member_records" setting: the tools that read the asking member's own
 * sign-ups and costumes, and the event buttons they allow.
 */
class AskAssistantMemberRecordsTest extends TestCase
{
    use RefreshDatabase;
    use UsesAssistantPlugin;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableAssistant(['use_member_records' => true]);
        $this->trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        RateLimiter::clear('assistant:minute:'.$this->trooper->id);
    }

    public function test_off_by_default_ask_has_no_member_tools_and_no_event_ids(): void
    {
        $this->enableAssistant(['use_member_records' => false]);
        $this->claude->queue(FakeClaudeClient::answer('Open My account.'));

        AskAssistant::call(actor: $this->trooper, question: 'What am I signed up for?');

        $request = $this->claude->requests[0];
        $this->assertSame(['search_faq', 'get_tracker_rules'], array_column($request['tools'], 'name'));
        $this->assertArrayNotHasKey('events', $request['output_config']['format']['schema']['properties']);
        $this->assertStringContainsString("You can't see this member's own records", $request['system'][0]['text']);
    }

    public function test_on_ask_gets_the_member_tools_and_may_answer_with_event_ids(): void
    {
        $this->claude->queue(FakeClaudeClient::answer('Nothing yet.', events: []));

        AskAssistant::call(actor: $this->trooper, question: 'What am I signed up for?');

        $request = $this->claude->requests[0];
        $this->assertSame(
            ['search_faq', 'get_tracker_rules', ...AssistantTools::MEMBER_TOOLS],
            array_column($request['tools'], 'name'),
        );
        $this->assertSame(['answer', 'pages', 'events'], $request['output_config']['format']['schema']['required']);
        $this->assertStringContainsString('nobody else\'s', $request['system'][0]['text']);
    }

    public function test_never_for_a_minor(): void
    {
        $minor = Trooper::factory()->asMember()->create([Trooper::DATE_OF_BIRTH => now()->subYears(15)]);
        $this->claude->queue(
            FakeClaudeClient::toolCall('get_my_signups', []),
            FakeClaudeClient::answer('Sorry.'),
        );

        AskAssistant::call(actor: $minor, question: 'What am I signed up for?');

        $this->assertSame(['search_faq', 'get_tracker_rules'], array_column($this->claude->requests[0]['tools'], 'name'));
        $result = $this->claude->requests[1]['messages'][2]['content'][0];
        $this->assertTrue($result['is_error']);
        $this->assertSame('This tool is not available.', $result['content']);
    }

    public function test_links_only_events_its_tools_returned(): void
    {
        $mine = $this->upcomingSignUp('Comic Con');
        $other = Event::factory()->create([Event::NAME => 'Someone Else\'s Troop']);
        $this->claude->queue(
            FakeClaudeClient::toolCall('get_my_signups', []),
            FakeClaudeClient::answer('You are going to Comic Con.', ['events'], events: [$mine->id, $other->id]),
        );

        $reply = AskAssistant::call(actor: $this->trooper, question: 'What am I signed up for?');

        $this->assertSame(AskOutcome::ANSWERED, $reply->outcome);
        $this->assertSame([
            ['key' => "event-{$mine->id}", 'label' => 'Comic Con', 'url' => route('events.display', ['event' => $mine->id])],
            ['key' => 'events', 'label' => 'Upcoming events', 'url' => route('events.list')],
        ], $reply->pages);
        $result = $this->claude->requests[1]['messages'][2]['content'][0]['content'];
        $this->assertStringContainsString('"event": "Comic Con"', $result);
        $this->assertStringNotContainsString($this->trooper->display_name, $result);
    }

    public function test_gives_the_event_of_the_page_asked_from(): void
    {
        $event = $this->upcomingSignUp('Comic Con');
        $this->claude->queue(
            FakeClaudeClient::toolCall('explain_signup', ['event_id' => $event->id]),
            FakeClaudeClient::answer('You are going.', events: [$event->id]),
        );

        $reply = AskAssistant::call(
            actor: $this->trooper,
            question: 'Am I on this one?',
            page: (string) parse_url(route('events.display', ['event' => $event->id]), PHP_URL_PATH),
        );

        $this->assertStringContainsString("- Event id of that page: {$event->id}", $this->claude->requests[0]['system'][2]['text']);
        $this->assertSame(["event-{$event->id}"], array_column($reply->pages, 'key'));
    }

    public function test_an_event_the_member_cannot_see_is_not_found(): void
    {
        $draft = Event::factory()->create([Event::STATUS => EventStatus::DRAFT]);
        $this->claude->queue(
            FakeClaudeClient::toolCall('explain_signup', ['event_id' => $draft->id]),
            FakeClaudeClient::answer('I can\'t find that event.', events: [$draft->id]),
        );

        $reply = AskAssistant::call(actor: $this->trooper, question: 'Why can\'t I sign up?');

        $result = $this->claude->requests[1]['messages'][2]['content'][0]['content'];
        $this->assertStringContainsString('no event with that id', $result);
        $this->assertSame([], $reply->pages);
    }

    private function upcomingSignUp(string $name): Event
    {
        $event = Event::factory()->create([
            Event::NAME => $name,
            Event::STATUS => EventStatus::OPEN,
            Event::EVENT_START => now()->addDays(3),
            Event::EVENT_END => now()->addDays(3)->addHours(4),
        ]);
        $shift = EventShift::factory()->forEvent($event)->create([
            EventShift::STATUS => EventStatus::OPEN,
            EventShift::SHIFT_STARTS_AT => now()->addDays(3),
            EventShift::SHIFT_ENDS_AT => now()->addDays(3)->addHours(4),
        ]);
        EventTrooper::factory()->forEventShift($shift)->forTrooper($this->trooper)->asGoing()->create();

        return $event;
    }
}
