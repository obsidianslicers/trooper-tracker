<?php

declare(strict_types=1);

namespace Tests\Unit\Models\Scopes;

use App\Models\Award;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasAwardScopesTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_for_matches_part_of_the_name(): void
    {
        $match = Award::factory()->create([Award::NAME => 'Hoth Survivor']);
        Award::factory()->create([Award::NAME => 'Endor Ranger']);

        $result = Award::query()->searchFor('surviv')->pluck(Award::ID)->all();

        $this->assertSame([$match->id], $result);
    }

    public function test_search_for_ignores_wildcards_the_searcher_typed_at_the_ends(): void
    {
        $query = Award::query()->searchFor('%Hoth%');

        $this->assertSame(['%Hoth%'], $query->getBindings());
    }
}
