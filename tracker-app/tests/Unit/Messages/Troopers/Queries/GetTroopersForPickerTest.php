<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Troopers\Queries;

use App\Enums\TrooperSearchMode;
use App\Messages\Troopers\Queries\GetTroopersForPicker;
use App\Models\Filters\TrooperFilter;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use App\Models\TrooperFriend;
use App\Models\TrooperOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class GetTroopersForPickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_returns_empty_collection_when_filter_has_no_criteria(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request);

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertEmpty($result);
    }

    public function test_handle_returns_nothing_while_the_search_term_is_under_three_characters(): void
    {
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Alpha Trooper')->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Bravo Trooper')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request(['search_term' => 'jo']));

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertEmpty($result);
    }

    public function test_handle_with_friends_picker_mode_lists_friends_while_the_search_term_is_short(): void
    {
        $requesting_trooper = Trooper::factory()->asMember()->create();
        $friend = Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Alpha Friend')->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Non Friend')->create();

        TrooperFriend::factory()->forTrooper($requesting_trooper)->forFriend($friend)->create();

        $filter = new TrooperFilter(new Request(['search_term' => 'no']));

        $result = (new GetTroopersForPicker($requesting_trooper, $filter, [
            'picker_mode' => TrooperSearchMode::FRIENDS->value,
        ]))->handle();

        $this->assertSame(['Alpha Friend'], $result->pluck(Trooper::DISPLAY_NAME)->all());
    }

    public function test_handle_returns_at_most_max_results_best_matches_first(): void
    {
        Trooper::factory()->count(GetTroopersForPicker::MAX_RESULTS + 5)->asMember()->withSetupCompleted()
            ->sequence(fn ($sequence) => [Trooper::DISPLAY_NAME => sprintf('Alpha Trooper %02d', $sequence->index)])
            ->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Trooper Zulu')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request(['search_term' => 'Trooper']));

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertCount(GetTroopersForPicker::MAX_RESULTS, $result);
        $this->assertSame('Trooper Zulu', $result->first()->display_name);
    }

    public function test_handle_filters_by_organization_id_when_provided(): void
    {
        $trooper = Trooper::factory()->asMember()->create();

        $org_included = Organization::factory()->withName('Included Org')->create();
        $org_excluded = Organization::factory()->withName('Excluded Org')->create();

        $member_inside = Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withDisplayName('Inside Member')
            ->create();
        $member_outside = Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withDisplayName('Outside Member')
            ->create();

        TrooperOrganization::factory()
            ->forTrooper($member_inside)
            ->forOrganization($org_included)
            ->create();

        TrooperOrganization::factory()
            ->forTrooper($member_outside)
            ->forOrganization($org_excluded)
            ->create();

        $filter = new TrooperFilter(new Request(['search_term' => 'Member']));

        $result = (new GetTroopersForPicker($trooper, $filter, [
            'organization_id' => $org_included->id,
        ]))->handle();

        $this->assertCount(1, $result);
        $this->assertSame('Inside Member', $result->first()->display_name);
    }

    public function test_handle_filters_by_search_term(): void
    {
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Alpha Trooper')->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Zeta Squad')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request(['search_term' => 'Alpha']));

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertCount(1, $result);
        $this->assertSame('Alpha Trooper', $result->first()->display_name);
    }

    public function test_handle_filters_by_organization_identifier(): void
    {
        $trooper = Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Identifier Match')->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('No Identifier')->create();

        TrooperOrganization::factory()
            ->forTrooper($trooper)
            ->forOrganization(Organization::factory()->create())
            ->withIdentifier('TK-421')
            ->create();

        $requesting_trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request(['search_term' => 'TK-421']));

        $result = (new GetTroopersForPicker($requesting_trooper, $filter, []))->handle();

        $this->assertSame(['Identifier Match'], $result->pluck(Trooper::DISPLAY_NAME)->all());
    }

    public function test_handle_orders_by_relevance_when_search_term_present(): void
    {
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Anakin Skywalker')->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Skywalker Ranch')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request(['search_term' => 'Skywalker']));

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertSame(
            ['Skywalker Ranch', 'Anakin Skywalker'],
            $result->pluck(Trooper::DISPLAY_NAME)->all()
        );
    }

    public function test_handle_falls_back_to_loose_search_when_full_search_finds_nothing(): void
    {
        $this->createMemberNamed('Matthew Drennan');
        $this->createMemberNamed('Other Trooper');

        $trooper = $this->createMemberNamed('Picker Actor');
        $filter = new TrooperFilter(new Request(['search_term' => 'Matthew Smith']));

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertSame(['Matthew Drennan'], $result->pluck(Trooper::DISPLAY_NAME)->all());
    }

    public function test_handle_finds_members_who_have_not_finished_account_setup(): void
    {
        Trooper::factory()->asMember()->withSetupIncomplete()->withDisplayName('Incomplete Setup')->create();
        Trooper::factory()->asMember()->withSetupCompleted()->withDisplayName('Complete Setup')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request(['search_term' => 'Setup']));

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertEqualsCanonicalizing(
            ['Complete Setup', 'Incomplete Setup'],
            $result->pluck(Trooper::DISPLAY_NAME)->all()
        );
    }

    public function test_handle_includes_minor_when_requesting_trooper_is_guardian(): void
    {
        $guardian = Trooper::factory()->asMember()->create();

        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withDisplayName('Guardian Minor')
            ->withGuardian($guardian)
            ->create();

        $filter = new TrooperFilter(new Request(['search_term' => 'Guardian Minor']));

        $result = (new GetTroopersForPicker($guardian, $filter, []))->handle();

        $this->assertCount(1, $result);
        $this->assertSame('Guardian Minor', $result->first()->display_name);
    }

    public function test_handle_excludes_minor_when_requesting_trooper_is_not_guardian(): void
    {
        $guardian = Trooper::factory()->asMember()->create();
        $requesting_trooper = Trooper::factory()->asMember()->create();

        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withDisplayName('Hidden Minor')
            ->withGuardian($guardian)
            ->create();

        $filter = new TrooperFilter(new Request(['search_term' => 'Hidden Minor']));

        $result = (new GetTroopersForPicker($requesting_trooper, $filter, []))->handle();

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
            ->withDisplayName('Moderated Trooper')
            ->create();
        $outside_trooper = Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withDisplayName('Outside Trooper')
            ->create();

        TrooperAssignment::factory()
            ->forTrooper($moderated_trooper)
            ->forOrganization($moderated_org)
            ->asMember()
            ->create();

        $filter = new TrooperFilter(new Request(['search_term' => 'Trooper']));

        $result = (new GetTroopersForPicker($moderator, $filter, [
            'moderated_only' => true,
        ]))->handle();

        $this->assertCount(1, $result);
        $this->assertSame('Moderated Trooper', $result->first()->display_name);
    }

    public function test_handle_excludes_inactive_troopers(): void
    {
        Trooper::factory()->asMember()->withDisplayName('Active Trooper')->create();
        Trooper::factory()->asMember()->asRetired()->withDisplayName('Retired Trooper')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request(['search_term' => 'Trooper']));

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertSame(['Active Trooper'], $result->pluck(Trooper::DISPLAY_NAME)->all());
    }

    public function test_handle_returns_results_sorted_by_display_name(): void
    {
        Trooper::factory()->asMember()->withDisplayName('Zulu Trooper')->create();
        Trooper::factory()->asMember()->withDisplayName('Alpha Trooper')->create();
        Trooper::factory()->asMember()->withDisplayName('Bravo Trooper')->create();

        $trooper = Trooper::factory()->asMember()->create();
        $filter = new TrooperFilter(new Request(['search_term' => 'Trooper']));

        $result = (new GetTroopersForPicker($trooper, $filter, []))->handle();

        $this->assertSame(
            ['Alpha Trooper', 'Bravo Trooper', 'Zulu Trooper'],
            $result->pluck(Trooper::DISPLAY_NAME)->all()
        );
    }

    public function test_handle_with_friends_picker_mode_filters_to_friend_ids_for_requesting_trooper(): void
    {
        $requesting_trooper = Trooper::factory()
            ->asMember()
            ->withDisplayName('Requesting Trooper')
            ->create();
        $friend_target = Trooper::factory()->asMember()->withDisplayName('Friend Target')->create();
        Trooper::factory()->asMember()->withDisplayName('Friend Stranger')->create();

        TrooperFriend::factory()
            ->forTrooper($requesting_trooper)
            ->forFriend($friend_target)
            ->create();

        $filter = new TrooperFilter(new Request(['search_term' => 'Friend Target']));

        $result = (new GetTroopersForPicker($requesting_trooper, $filter, [
            'picker_mode' => TrooperSearchMode::FRIENDS->value,
        ]))->handle();

        $this->assertSame(['Friend Target'], $result->pluck(Trooper::DISPLAY_NAME)->all());
    }

    public function test_handle_with_friends_picker_mode_returns_results_without_filter_criteria(): void
    {
        $requesting_trooper = Trooper::factory()->asMember()->create();
        $friend_alpha = Trooper::factory()->asMember()->withDisplayName('Alpha Friend')->create();
        $friend_bravo = Trooper::factory()->asMember()->withDisplayName('Bravo Friend')->create();
        Trooper::factory()->asMember()->withDisplayName('Non Friend')->create();

        TrooperFriend::factory()->forTrooper($requesting_trooper)->forFriend($friend_alpha)->create();
        TrooperFriend::factory()->forTrooper($requesting_trooper)->forFriend($friend_bravo)->create();

        $filter = new TrooperFilter(new Request);

        $result = (new GetTroopersForPicker($requesting_trooper, $filter, [
            'picker_mode' => TrooperSearchMode::FRIENDS->value,
        ]))->handle();

        $this->assertSame(['Alpha Friend', 'Bravo Friend'], $result->pluck(Trooper::DISPLAY_NAME)->all());
    }

    public function test_handle_returns_empty_collection_when_friends_picker_mode_has_no_friends(): void
    {
        $requesting_trooper = Trooper::factory()->asMember()->create();
        Trooper::factory()->asMember()->withDisplayName('Unrelated Trooper')->create();

        $filter = new TrooperFilter(new Request);

        $result = (new GetTroopersForPicker($requesting_trooper, $filter, [
            'picker_mode' => TrooperSearchMode::FRIENDS->value,
        ]))->handle();

        $this->assertEmpty($result);
    }

    public function test_handle_with_friends_picker_mode_and_goodall_search_term_when_not_local(): void
    {
        $this->assertFalse(app()->isLocal());

        $requesting_trooper = Trooper::factory()
            ->asMember()
            ->withDisplayName('Requesting Trooper')
            ->create();

        $friend_goodall = Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withDisplayName('TK Goodall')
            ->create();

        $friend_without_setup = Trooper::factory()
            ->asMember()
            ->withSetupIncomplete()
            ->withDisplayName('DZ Goodall')
            ->create();

        Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withDisplayName('AA Goodall')
            ->create();

        $filter = new TrooperFilter(new Request(['search_term' => 'Goodall']));

        $result = (new GetTroopersForPicker($requesting_trooper, $filter, [
            'picker_mode' => TrooperSearchMode::FRIENDS->value,
        ]))->handle();

        $this->assertSame(
            ['AA Goodall', 'DZ Goodall', 'TK Goodall'],
            $result->pluck(Trooper::DISPLAY_NAME)->all()
        );
    }

    private function createMemberNamed(string $name): Trooper
    {
        return Trooper::factory()
            ->asMember()
            ->withSetupCompleted()
            ->withDisplayName($name)
            ->withLegalName($name)
            ->withEmail(str_replace(' ', '.', strtolower($name)).'@example.com')
            ->create();
    }
}
