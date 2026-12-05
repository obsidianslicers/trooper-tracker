<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use App\Models\Faq;
use App\Models\FaqSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Assistant\Messages\Queries\SearchFaqs;

class SearchFaqsTest extends TestCase
{
    use RefreshDatabase;

    public function test_ranks_title_matches_above_answer_matches(): void
    {
        $section = FaqSection::factory()->create([FaqSection::LABEL => 'Account']);
        Faq::factory()->withSection($section)->create([
            Faq::TITLE => 'Updating your email',
            Faq::DESCRIPTION => 'Costumes are listed on the account page too.',
        ]);
        Faq::factory()->withSection($section)->create([
            Faq::TITLE => 'Adding costumes',
            Faq::DESCRIPTION => 'Open *My account* and pick the Costumes tab.',
        ]);
        Faq::factory()->withSection($section)->create([Faq::TITLE => 'Parking', Faq::DESCRIPTION => 'Ask the EC.']);

        $hits = (new SearchFaqs('How do I add a costume?'))->handle();

        $this->assertSame(['Adding costumes', 'Updating your email'], array_column($hits, 'title'));
        $this->assertSame('Open My account and pick the Costumes tab.', $hits[0]['answer']);
        $this->assertSame('Account', $hits[0]['section']);
    }

    public function test_returns_nothing_for_only_common_words(): void
    {
        Faq::factory()->withSection(FaqSection::factory()->create())->create([Faq::TITLE => 'How do I do this?']);

        $this->assertSame([], (new SearchFaqs('how do I'))->handle());
    }

    public function test_returns_at_most_the_limit(): void
    {
        $section = FaqSection::factory()->create();
        Faq::factory()->count(8)->withSection($section)->create([Faq::TITLE => 'Troop credit']);

        $this->assertCount(5, (new SearchFaqs('troop credit'))->handle());
    }
}
