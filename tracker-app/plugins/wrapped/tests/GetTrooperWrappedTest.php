<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Wrapped\Messages\Commands\GenerateTrooperWrapped;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetTrooperWrapped;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;

class GetTrooperWrappedTest extends TestCase
{
    use RefreshDatabase;
    use UsesWrappedPlugin;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableWrapped();
        $this->trooper = Trooper::factory()->asMember()->create();
        $this->travelTo('2026-12-08 12:00');
    }

    public function test_works_out_the_numbers_without_saving_them(): void
    {
        $this->troop($this->trooper, '2026-03-01 10:00');

        $subject = GetTrooperWrapped::call(trooper: $this->trooper, year: 2026);

        $this->assertSame(1, $subject->stats['troops']);
        $this->assertFalse($subject->exists);
        $this->assertSame(0, Wrapped::count());
    }

    public function test_plays_the_kept_copy_while_it_is_up_to_date(): void
    {
        $this->troop($this->trooper, '2026-03-01 10:00');
        $kept = GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026);

        $subject = GetTrooperWrapped::call(trooper: $this->trooper, year: 2026);

        $this->assertTrue($subject->is($kept));
    }

    public function test_nothing_below_the_minimum_troops(): void
    {
        $this->enableWrapped(['minimum_troops' => 2]);
        $this->troop($this->trooper, '2026-03-01 10:00');

        $this->assertNull(GetTrooperWrapped::call(trooper: $this->trooper, year: 2026));
    }
}
