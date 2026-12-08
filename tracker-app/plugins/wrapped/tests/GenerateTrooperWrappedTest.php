<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Tests;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use TroopTracker\Plugins\Wrapped\Messages\Commands\GenerateTrooperWrapped;
use TroopTracker\Plugins\Wrapped\Models\Wrapped;

class GenerateTrooperWrappedTest extends TestCase
{
    use RefreshDatabase;
    use UsesWrappedPlugin;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableWrapped();
        $this->trooper = Trooper::factory()->asMember()->create();
    }

    public function test_keeps_the_numbers_with_the_trooper_standing(): void
    {
        $this->travelTo('2026-12-08 12:00');
        $this->troop($this->trooper, '2026-03-01 10:00');
        $this->troop($this->trooper, '2026-04-01 10:00');
        $this->troop(Trooper::factory()->asMember()->create(), '2026-04-01 10:00');

        $wrapped = GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026);

        $this->assertSame(2, $wrapped->stats['troops']);
        $this->assertSame(['rank' => 1, 'troopers' => 2], $wrapped->stats['standing']);
        $this->assertSame(3, $wrapped->stats['garrison']['troops']);
        $this->assertArrayNotHasKey('troop_counts', $wrapped->stats['garrison']);
    }

    public function test_brings_the_numbers_up_to_date_until_the_year_settles(): void
    {
        $this->travelTo('2026-12-08 12:00');
        $this->troop($this->trooper, '2026-03-01 10:00');
        GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026);

        $this->troop($this->trooper, '2026-12-20 10:00');
        $this->travelTo('2026-12-08 12:30');
        $this->assertSame(1, GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026)->stats['troops']);

        $this->travelTo('2026-12-21 12:00');
        Cache::flush();
        $this->assertSame(2, GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026)->stats['troops']);
    }

    public function test_a_settled_year_plays_the_kept_copy(): void
    {
        $this->travelTo('2027-02-01 12:00');
        $this->troop($this->trooper, '2026-03-01 10:00');
        GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026);

        $this->troop($this->trooper, '2026-05-01 10:00');
        $this->travelTo('2027-06-01 12:00');
        Cache::flush();

        $this->assertSame(1, GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026)->stats['troops']);
    }

    public function test_no_wrapped_below_the_minimum_troops(): void
    {
        $this->enableWrapped(['minimum_troops' => 2]);
        $this->troop($this->trooper, '2026-03-01 10:00');

        $this->assertNull(GenerateTrooperWrapped::call(trooper: $this->trooper, year: 2026));
        $this->assertSame(0, Wrapped::count());
    }
}
