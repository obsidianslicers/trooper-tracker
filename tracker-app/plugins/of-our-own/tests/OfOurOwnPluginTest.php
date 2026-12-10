<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\OfOurOwn\Tests;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use TroopTracker\Plugins\OfOurOwn\Http\Controllers\Pages\ShowChapterController;
use TroopTracker\Plugins\OfOurOwn\Support\Book;

class OfOurOwnPluginTest extends TestCase
{
    use RefreshDatabase;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $plugins = $this->app->make(PluginManager::class);
        $plugins->enable('of-our-own');
        $plugins->load($plugins->findOrFail('of-our-own'));
        config(['plugins.of-our-own.content_path' => __DIR__.'/Fixtures/content']);
        Route::getRoutes()->refreshNameLookups();

        $this->trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();
    }

    public function test_book_reads_pages_in_reading_order(): void
    {
        $subject = $this->app->make(Book::class);

        $chapters = $subject->chapters();

        $this->assertSame(
            ['pr', 's01-ch01', 's01-ch02', 's02-ch01', 'ep', 'cr'],
            $chapters->pluck('slug')->all(),
        );
        $this->assertSame('TEST BOOK', $subject->title());
        $this->assertSame('by A. Trooper', $subject->byline());
    }

    public function test_book_reads_titles_labels_and_sections(): void
    {
        $chapters = $this->app->make(Book::class)->chapters()->keyBy('slug');

        $this->assertSame('Credits', $chapters['cr']->title);
        $this->assertSame('PROLOGUE', $chapters['pr']->title);
        $this->assertNull($chapters['pr']->label);
        $this->assertSame('CHAPTER 1', $chapters['s01-ch01']->label);
        $this->assertSame('Steal or Starve', $chapters['s01-ch01']->title);
        $this->assertStringNotContainsString('CHAPTER', $chapters['s01-ch01']->body);
        $this->assertSame('SECTION I', $chapters['s01-ch01']->section->label);
        $this->assertSame('RECRUITMENT', $chapters['s01-ch01']->section->title);
        $this->assertSame('The Bargain', $chapters['s01-ch01']->section->subtitle);
        $this->assertNull($chapters['s02-ch01']->section->subtitle);
    }

    public function test_contents_lists_sections_and_chapters_but_not_the_authors_toc(): void
    {
        $this->actingAs($this->trooper)->get(route('plugins.of-our-own.index'))
            ->assertOk()
            ->assertSee('TEST BOOK')
            ->assertSee('by A. Trooper')
            ->assertSeeInOrder(['PROLOGUE', 'SECTION I', 'Steal or Starve', 'SECTION II', 'Gate Four', 'EPILOGUE', 'Credits'])
            ->assertDontSee('Start reading')
            ->assertDontSee('Author notes')
            ->assertSee('Share+Tech+Mono', false);
    }

    public function test_chapter_renders_markdown_without_raw_html_and_sets_the_bookmark(): void
    {
        $this->actingAs($this->trooper)
            ->get(route('plugins.of-our-own.chapters.show', 's01-ch01'))
            ->assertOk()
            ->assertSeeInOrder(['SECTION I', 'RECRUITMENT', 'The Bargain', '02', 'Steal or Starve'])
            ->assertDontSee('CHAPTER 1')
            ->assertSee('<p>The shuttle dropped out of hyperspace.</p>', false)
            ->assertSee('<hr />', false)
            ->assertDontSee('alert(1)', false)
            ->assertSee(route('plugins.of-our-own.chapters.show', 'pr'), false)
            ->assertSee(route('plugins.of-our-own.chapters.show', 's01-ch02'), false)
            ->assertCookie(ShowChapterController::BOOKMARK_COOKIE, 's01-ch01');
    }

    public function test_section_card_shows_only_on_the_sections_first_chapter(): void
    {
        $this->actingAs($this->trooper)
            ->get(route('plugins.of-our-own.chapters.show', 's01-ch02'))
            ->assertOk()
            ->assertDontSee('The Bargain');
    }

    public function test_last_page_ends_the_book(): void
    {
        $this->actingAs($this->trooper)
            ->get(route('plugins.of-our-own.chapters.show', 'cr'))
            ->assertOk()
            ->assertSee('End of transmission');
    }

    public function test_contents_offers_to_continue_from_the_bookmark(): void
    {
        $this->actingAs($this->trooper)
            ->withCookie(ShowChapterController::BOOKMARK_COOKIE, 's01-ch02')
            ->get(route('plugins.of-our-own.index'))
            ->assertOk()
            ->assertSee('Continue reading: <span class="novel-title">Turned Away</span>', false)
            ->assertSeeInOrder(['Continue reading', 'PROLOGUE'])
            ->assertSeeInOrder(['id="novel-bookmark"', 'fa-bookmark', 'Turned Away', 'scrollIntoView'], false)
            ->assertDontSee('He tells it plainly.');
    }

    public function test_contents_shows_the_synopsis_between_start_reading_and_the_chapters(): void
    {
        $this->get(route('plugins.of-our-own.index'))
            ->assertOk()
            ->assertSeeInOrder(['by A. Trooper', '<em>A trooper looks back.</em>', 'He tells it plainly.', 'PROLOGUE'], false);
    }

    public function test_contents_shows_the_synopsis_when_the_bookmark_is_for_no_chapter(): void
    {
        $this->withCookie(ShowChapterController::BOOKMARK_COOKIE, 'gone')
            ->get(route('plugins.of-our-own.index'))
            ->assertOk()
            ->assertSee('He tells it plainly.');
    }

    public function test_contents_without_a_bookmark_shows_no_icon_and_does_not_scroll(): void
    {
        $this->get(route('plugins.of-our-own.index'))
            ->assertOk()
            ->assertDontSee('fa-bookmark', false)
            ->assertDontSee('scrollIntoView', false);
    }

    public function test_pages_carry_the_loading_signal(): void
    {
        $this->get(route('plugins.of-our-own.chapters.show', 'pr'))
            ->assertOk()
            ->assertSee('id="novel-busy"', false)
            ->assertSee('Receiving transmission');
    }

    public function test_unknown_chapter_is_not_found(): void
    {
        $this->actingAs($this->trooper)
            ->get(route('plugins.of-our-own.chapters.show', 'toc'))
            ->assertNotFound();
    }

    public function test_guests_can_read_it_and_keep_a_bookmark(): void
    {
        $this->get(route('plugins.of-our-own.index'))
            ->assertOk()
            ->assertSee(route('plugins.of-our-own.index'), false);

        $this->get(route('plugins.of-our-own.chapters.show', 'pr'))
            ->assertOk()
            ->assertSee('Rain fell.')
            ->assertCookie(ShowChapterController::BOOKMARK_COOKIE, 'pr');
    }

    public function test_footer_links_to_the_book_and_navbar_does_not(): void
    {
        $response = $this->get(route('faq'))->assertOk();

        $response->assertSeeInOrder(['<footer>', 'TEST BOOK', '</footer>'], false);
        $this->assertStringNotContainsString(
            'TEST BOOK',
            explode('<footer>', $response->getContent())[0],
        );
    }
}
