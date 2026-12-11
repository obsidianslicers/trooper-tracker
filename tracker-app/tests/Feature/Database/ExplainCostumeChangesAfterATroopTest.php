<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Faq;
use Database\Seeders\FaqSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Database\Fixtures\FaqBefore20261125Seeder;
use Tests\TestCase;

class ExplainCostumeChangesAfterATroopTest extends TestCase
{
    use RefreshDatabase;

    private const TITLE = 'Can I update my signup after the fact?';

    public function test_up_adds_the_window_to_the_seeded_answer(): void
    {
        $this->seed(FaqBefore20261125Seeder::class);
        $this->migration('2026_11_25_000001_update_faq_answers')->up();

        $this->migration('2026_12_11_000001_explain_costume_changes_after_a_troop')->up();

        $this->assertStringContainsString('**30 days after the event ends**', $this->answer());
    }

    public function test_up_keeps_an_answer_command_staff_edited(): void
    {
        $this->seed(FaqBefore20261125Seeder::class);
        $this->migration('2026_11_25_000001_update_faq_answers')->up();
        Faq::where(Faq::TITLE, self::TITLE)->update([Faq::DESCRIPTION => 'Ask your squad leader.']);

        $this->migration('2026_12_11_000001_explain_costume_changes_after_a_troop')->up();

        $this->assertSame('Ask your squad leader.', $this->answer());
    }

    public function test_a_fresh_faq_gets_the_same_answer_as_the_migration(): void
    {
        $this->seed(FaqSeeder::class);

        $migration = $this->migration('2026_12_11_000001_explain_costume_changes_after_a_troop');

        $this->assertSame($migration::DESCRIPTION, $this->answer());
    }

    private function answer(): string
    {
        return str_replace("\r\n", "\n", (string) Faq::where(Faq::TITLE, self::TITLE)->value(Faq::DESCRIPTION));
    }

    private function migration(string $name): Migration
    {
        return require database_path("migrations/{$name}.php");
    }
}
