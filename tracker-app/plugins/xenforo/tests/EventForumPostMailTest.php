<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Mail\EventForumPostMail;

/**
 * @see EventForumPostMail
 */
class EventForumPostMailTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    public function test_envelope_contains_expected_subject(): void
    {
        config(['mail.prefix' => '[TEST]']);

        $subject = new EventForumPostMail(Event::factory()->create(), 'Poster', 'Hello', null);

        $this->assertSame('[TEST] New Forum Reply', $subject->envelope()->subject);
        $this->assertSame([], $subject->attachments());
    }

    public function test_body_quotes_the_reply_and_links_the_post_and_event(): void
    {
        $event = Event::factory()->create([Event::NAME => 'Hoth Day Parade']);
        $subject = new EventForumPostMail(
            $event,
            'Vader <3',
            '<b>See you</b> at the gate.',
            'https://forum.example.com/posts/42',
        );

        $html = $subject->render();

        $this->assertStringContainsString('Hoth Day Parade', $html);
        $this->assertStringContainsString('<b>Vader &lt;3</b> posted:', $html);
        $this->assertStringContainsString('See you at the gate.', $html);
        $this->assertStringNotContainsString('<b>See you</b>', $html);
        $this->assertStringContainsString('https://forum.example.com/posts/42', $html);
        $this->assertStringContainsString(route('events.display', compact('event')), $html);
    }

    public function test_body_shortens_long_replies_and_skips_a_missing_post_link(): void
    {
        $subject = new EventForumPostMail(Event::factory()->create(), 'Poster', str_repeat('a', 400), null);

        $html = $subject->render();

        $this->assertStringContainsString(str_repeat('a', 300).'...', $html);
        $this->assertStringNotContainsString(str_repeat('a', 301), $html);
        $this->assertStringNotContainsString('View the reply on the forum', $html);
    }
}
