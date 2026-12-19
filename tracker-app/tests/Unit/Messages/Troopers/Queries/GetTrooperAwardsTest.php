<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Troopers\Queries;

use App\Messages\Troopers\Queries\GetTrooperAwards;
use App\Models\Award;
use App\Models\AwardTrooper;
use App\Models\Organization;
use App\Models\Trooper;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Tests\TestCase;

class GetTrooperAwardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_returns_awards_in_lookback_with_expected_relations(): void
    {
        $organization = Organization::factory()->asOrganization()->create();
        $award = Award::factory()->withOrganization($organization)->create();
        $trooper = Trooper::factory()->asMember()->create();

        $included = AwardTrooper::factory()
            ->forAward($award)
            ->forTrooper($trooper)
            ->onDate(Carbon::now()->subDays(5)->toDateString())
            ->create();

        AwardTrooper::factory()
            ->forAward($award)
            ->forTrooper($trooper)
            ->onDate(Carbon::now()->subDays(90)->toDateString())
            ->create();

        $result = (new GetTrooperAwards(30))->handle();

        $this->assertCount(1, $result);
        $this->assertSame($included->id, $result->first()->id);
        $this->assertTrue($result->first()->relationLoaded('award'));
        $this->assertTrue($result->first()->relationLoaded('trooper'));
        $this->assertTrue($result->first()->award->relationLoaded('organization'));
    }

    public function test_handle_orders_results_by_award_date_descending(): void
    {
        $organization = Organization::factory()->asOrganization()->create();
        $award = Award::factory()->withOrganization($organization)->create();
        $trooper = Trooper::factory()->asMember()->create();

        AwardTrooper::factory()
            ->forAward($award)
            ->forTrooper($trooper)
            ->onDate(Carbon::now()->subDays(10)->toDateString())
            ->create();

        AwardTrooper::factory()
            ->forAward($award)
            ->forTrooper($trooper)
            ->onDate(Carbon::now()->subDays(2)->toDateString())
            ->create();

        $result = (new GetTrooperAwards(30))->handle();

        $this->assertGreaterThanOrEqual(
            $result->last()->award_date->timestamp,
            $result->first()->award_date->timestamp,
        );
    }

    public function test_handle_pages_through_every_award_when_there_is_no_lookback(): void
    {
        $award = Award::factory()->withOrganization(Organization::factory()->asOrganization()->create())->create();
        $recipients = Trooper::factory()->asMember()->count(3)->create();

        //  given on the same day, long ago: each shows up once across the pages
        foreach ($recipients as $recipient)
        {
            AwardTrooper::factory()->forAward($award)->forTrooper($recipient)->onDate('2010-05-01')->create();
        }

        $seen = collect();

        foreach ([1 => 2, 2 => 1] as $page => $expected_count)
        {
            Paginator::currentPageResolver(fn (): int => $page);

            $result = (new GetTrooperAwards(null, page_size: 2))->handle();

            $this->assertCount($expected_count, $result);
            $this->assertSame(3, $result->total());
            $seen->push(...$result->pluck(AwardTrooper::TROOPER_ID));
        }

        $this->assertEqualsCanonicalizing($recipients->modelKeys(), $seen->all());
    }
}
