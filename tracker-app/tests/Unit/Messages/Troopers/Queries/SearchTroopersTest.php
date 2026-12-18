<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Troopers\Queries;

use App\Enums\TrooperSearchMode;
use App\Messages\Troopers\Queries\SearchTroopers;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use App\Models\TrooperFriend;
use App\Models\TrooperOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTroopersTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_returns_empty_collection_when_filter_has_no_criteria(): void
    {
        $trooper = Trooper::factory()->asMember()->create();

        $subject = new SearchTroopers($trooper, '');

        $result = $subject->handle();

        $this->assertEmpty($result);
    }

    public function test_handle_filters_by_organization_id_when_provided(): void
    {
        $trooper = Trooper::factory()->asMember()->create();

        $org_included = Organization::factory()->withName('Included Org')->create();
        $org_excluded = Organization::factory()->withName('Excluded Org')->create();

        $member_inside = Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Inside Member')
            ->create();
        $member_outside = Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Outside Member')
            ->create();

        TrooperOrganization::factory()
            ->forTrooper($member_inside)
            ->forOrganization($org_included)
            ->create();

        TrooperOrganization::factory()
            ->forTrooper($member_outside)
            ->forOrganization($org_excluded)
            ->create();

        $subject = new SearchTroopers($trooper, 'Member', $org_included->id);

        $result = $subject->handle();

        $this->assertCount(1, $result);
        $this->assertSame('Inside Member', $result->first()->legal_name);
    }

    public function test_handle_filters_by_search_term(): void
    {
        Trooper::factory()->asMember()->withSetupCompleted()->withLegalName('Alpha Trooper')->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withLegalName('Zeta Squad')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $subject = new SearchTroopers($trooper, 'Alpha');

        $result = $subject->handle();

        $this->assertCount(1, $result);
        $this->assertSame('Alpha Trooper', $result->first()->legal_name);
    }

    public function test_handle_finds_members_who_have_not_finished_account_setup(): void
    {
        Trooper::factory()->asMember()->withSetupIncomplete()->withLegalName('Incomplete Setup')->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withLegalName('Complete Setup')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $subject = new SearchTroopers($trooper, 'Setup');

        $result = $subject->handle();

        $this->assertEqualsCanonicalizing(
            ['Complete Setup', 'Incomplete Setup'],
            $result->pluck(Trooper::LEGAL_NAME)->all()
        );
    }

    public function test_handle_includes_minor_when_requesting_trooper_is_guardian(): void
    {
        $guardian = Trooper::factory()->asMember()->create();

        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Guardian Minor')
            ->withGuardian($guardian)
            ->create();

        $subject = new SearchTroopers($guardian, 'Guardian Minor');

        $result = $subject->handle();

        $this->assertCount(1, $result);
        $this->assertSame('Guardian Minor', $result->first()->legal_name);
    }

    public function test_handle_excludes_minor_when_requesting_trooper_is_not_guardian(): void
    {
        $guardian = Trooper::factory()->asMember()->create();
        $requesting_trooper = Trooper::factory()->asMember()->create();

        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Hidden Minor')
            ->withGuardian($guardian)
            ->create();

        $subject = new SearchTroopers($requesting_trooper, 'Hidden Minor');

        $result = $subject->handle();

        $this->assertCount(0, $result);
    }

    public function test_handle_filters_by_moderated_only(): void
    {
        $moderator = Trooper::factory()->asModerator()->create();

        $moderated_org = Organization::factory()->asOrganization()->withNodePath('100.')->create();

        TrooperAssignment::factory()
            ->forTrooper($moderator)
            ->forOrganization($moderated_org)
            ->asModerator()
            ->create();

        $moderated_trooper = Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Moderated Trooper')
            ->create();
        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Outside Trooper')
            ->create();

        TrooperAssignment::factory()
            ->forTrooper($moderated_trooper)
            ->forOrganization($moderated_org)
            ->asMember()
            ->create();

        $subject = new SearchTroopers($moderator, 'Trooper', null, TrooperSearchMode::MODERATED);

        $result = $subject->handle();

        $this->assertCount(1, $result);
        $this->assertSame('Moderated Trooper', $result->first()->legal_name);
    }

    public function test_handle_returns_results_sorted_by_display_name(): void
    {
        Trooper::factory()->asMember()->withLegalName('Zulu Trooper')->withDisplayName('Zulu Trooper')->create();
        Trooper::factory()->asMember()->withLegalName('Alpha Trooper')->withDisplayName('Alpha Trooper')->create();
        Trooper::factory()->asMember()->withLegalName('Bravo Trooper')->withDisplayName('Bravo Trooper')->create();

        $trooper = Trooper::factory()->asMember()->create();

        $subject = new SearchTroopers($trooper, 'Trooper');

        $result = $subject->handle();

        $this->assertSame(
            ['Alpha Trooper', 'Bravo Trooper', 'Zulu Trooper'],
            $result->pluck(Trooper::LEGAL_NAME)->all(),
        );
    }

    public function test_handle_ranks_a_display_name_starting_with_the_term_first(): void
    {
        Trooper::factory()->asMember()->withDisplayName('Anakin Skywalker')->create();
        Trooper::factory()->asMember()->withDisplayName('Skywalker Ranch')->create();

        $trooper = Trooper::factory()->asMember()->create();

        $result = (new SearchTroopers($trooper, 'Skywalker'))->handle();

        $this->assertSame(['Skywalker Ranch', 'Anakin Skywalker'], $result->pluck(Trooper::DISPLAY_NAME)->all());
    }

    public function test_handle_returns_at_most_max_results(): void
    {
        Trooper::factory()->count(SearchTroopers::MAX_RESULTS + 5)->asMember()
            ->sequence(fn ($sequence) => [Trooper::DISPLAY_NAME => sprintf('Alpha Trooper %02d', $sequence->index)])
            ->create();

        $trooper = Trooper::factory()->asMember()->create();

        $result = (new SearchTroopers($trooper, 'a'))->handle();

        $this->assertCount(SearchTroopers::MAX_RESULTS, $result);
    }

    public function test_handle_with_admin_search_mode_allows_administrator_to_search_all_troopers(): void
    {
        $administrator = Trooper::factory()->asSystemOwner()->create();
        $guardian = Trooper::factory()->asMember()->create();

        Trooper::factory()
            ->asMember()
            ->asRetired()
            ->withLegalName('Admin Search Retired')
            ->create();

        Trooper::factory()
            ->asMember()
            ->withSetupIncomplete()
            ->withLegalName('Admin Search Incomplete')
            ->create();

        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Admin Search Minor')
            ->withGuardian($guardian)
            ->create();

        $subject = new SearchTroopers(
            $administrator,
            'Admin Search',
            null,
            TrooperSearchMode::ADMIN,
        );

        $result = $subject->handle();

        $this->assertEqualsCanonicalizing(
            ['Admin Search Incomplete', 'Admin Search Minor', 'Admin Search Retired'],
            $result->pluck(Trooper::LEGAL_NAME)->all(),
        );
    }

    public function test_handle_with_admin_search_mode_still_restricts_non_administrator(): void
    {
        $requesting_trooper = Trooper::factory()->asMember()->create();
        $guardian = Trooper::factory()->asMember()->create();

        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Admin Gate Adult')
            ->create();

        Trooper::factory()
            ->asMember()
            ->asRetired()
            ->withLegalName('Admin Gate Retired')
            ->create();

        Trooper::factory()
            ->asMember()
            ->withSetupIncomplete()
            ->withLegalName('Admin Gate Incomplete')
            ->create();

        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withLegalName('Admin Gate Minor')
            ->withGuardian($guardian)
            ->create();

        $subject = new SearchTroopers(
            $requesting_trooper,
            'Admin Gate',
            null,
            TrooperSearchMode::ADMIN,
        );

        $result = $subject->handle();

        $this->assertEqualsCanonicalizing(
            ['Admin Gate Adult', 'Admin Gate Incomplete'],
            $result->pluck(Trooper::LEGAL_NAME)->all()
        );
    }

    public function test_handle_with_friends_search_mode_returns_results_without_filter_criteria(): void
    {
        $requesting_trooper = Trooper::factory()->asMember()->create();
        $friend_alpha = Trooper::factory()->asMember()->withLegalName('Alpha Friend')->create();
        $friend_bravo = Trooper::factory()->asMember()->withLegalName('Bravo Friend')->create();
        Trooper::factory()->asMember()->withLegalName('Non Friend')->create();

        TrooperFriend::factory()->forTrooper($requesting_trooper)->forFriend($friend_alpha)->create();
        TrooperFriend::factory()->forTrooper($requesting_trooper)->forFriend($friend_bravo)->create();

        $subject = new SearchTroopers(
            $requesting_trooper,
            '',
            null,
            TrooperSearchMode::FRIENDS,
        );

        $result = $subject->handle();

        $this->assertSame(['Alpha Friend', 'Bravo Friend'], $result->pluck(Trooper::LEGAL_NAME)->all());
    }

    public function test_handle_returns_empty_collection_when_friends_search_mode_has_no_friends(): void
    {
        $requesting_trooper = Trooper::factory()->asMember()->create();
        Trooper::factory()->asMember()->withLegalName('Unrelated Trooper')->create();

        $subject = new SearchTroopers(
            $requesting_trooper,
            '',
            null,
            TrooperSearchMode::FRIENDS,
        );

        $result = $subject->handle();

        $this->assertEmpty($result);
    }
}
