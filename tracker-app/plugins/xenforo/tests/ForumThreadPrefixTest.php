<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;

/**
 * @see ForumThreadPrefix
 */
class ForumThreadPrefixTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        Storage::fake('local');
        config(['plugins.xenforo.use_prefixes' => true]);
        config(['plugins.xenforo.prefixes' => ['open' => 11, 'full' => 12, 'cancelled' => 13, 'completed' => 14]]);
    }

    private function eventWithOneShift(Event $event): EventShift
    {
        $event->event_shifts()->delete();

        return EventShift::factory()->forEvent($event)->create();
    }

    public function test_each_event_status_gets_its_prefix(): void
    {
        $open = Event::factory()->withTroopersAllowed(5)->create();
        $this->eventWithOneShift($open);

        $this->assertSame(11, ForumThreadPrefix::for($open));
        $this->assertSame(13, ForumThreadPrefix::for(Event::factory()->asCancelled()->create()));
        $this->assertSame(14, ForumThreadPrefix::for(Event::factory()->asClosed()->create()));
    }

    public function test_an_event_whose_every_shift_is_taken_is_full(): void
    {
        $event = Event::factory()->withTroopersAllowed(1)->create();
        $shift = $this->eventWithOneShift($event);
        EventTrooper::factory()->forEventShift($shift)->forTrooper(Trooper::factory()->create())
            ->asGoing()->create([EventTrooper::IS_HANDLER => false]);

        $this->assertSame(12, ForumThreadPrefix::for($event->fresh()));
    }

    public function test_an_unset_prefix_leaves_the_thread_alone(): void
    {
        config(['plugins.xenforo.prefixes' => ['open' => 0, 'full' => 0, 'cancelled' => 0, 'completed' => 14]]);
        $event = Event::factory()->create();
        $this->eventWithOneShift($event);

        $this->assertNull(ForumThreadPrefix::for($event));
        $this->assertTrue(ForumThreadPrefix::configured());

        config(['plugins.xenforo.prefixes' => ['open' => 0]]);

        $this->assertFalse(ForumThreadPrefix::configured());
    }

    public function test_the_forum_add_ons_prefixes_fill_in_for_empty_settings(): void
    {
        config(['plugins.xenforo.prefixes' => ['open' => 0, 'full' => 0, 'cancelled' => 0, 'completed' => 14]]);
        ForumThreadPrefix::rememberForumPrefixes([
            'open' => 21, 'full' => 22, 'cancelled' => 23, 'completed' => 24,
        ]);

        $this->assertSame(
            ['open' => 21, 'full' => 22, 'cancelled' => 23, 'completed' => 14],
            ForumThreadPrefix::ids(),
        );
    }

    public function test_prefixes_are_off_until_switched_on(): void
    {
        $defaults = require dirname(__DIR__).'/config/config.php';
        config([
            'plugins.xenforo.use_prefixes' => $defaults['use_prefixes'],
            'plugins.xenforo.prefixes' => $defaults['prefixes'],
        ]);

        $this->assertFalse(ForumThreadPrefix::enabled());
        $this->assertFalse(ForumThreadPrefix::configured());
    }

    public function test_typed_prefix_ids_are_only_used_while_prefixes_are_switched_on(): void
    {
        config(['plugins.xenforo.use_prefixes' => false]);
        $this->assertFalse(ForumThreadPrefix::enabled());
        $this->assertSame(['open' => 0, 'full' => 0, 'cancelled' => 0, 'completed' => 0], ForumThreadPrefix::ids());

        config(['plugins.xenforo.use_prefixes' => true]);
        $this->assertSame(['open' => 11, 'full' => 12, 'cancelled' => 13, 'completed' => 14], ForumThreadPrefix::ids());
    }

    public function test_the_env_variable_turns_prefixes_on_or_off(): void
    {
        foreach (['true' => true, 'false' => false] as $value => $expected)
        {
            putenv("XENFORO_USE_PREFIXES={$value}");
            $config = require dirname(__DIR__).'/config/config.php';
            config(['plugins.xenforo.use_prefixes' => $config['use_prefixes']]);

            $this->assertSame($expected, ForumThreadPrefix::enabled());
        }

        putenv('XENFORO_USE_PREFIXES');
    }
}
