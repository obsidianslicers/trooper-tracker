<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\MembershipStatus;
use App\Enums\OrganizationType;
use App\Models\Organization;
use App\Models\OrganizationCostume;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use App\Models\TrooperCostume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Models\OrganizationForum;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Services\XenforoUserSyncService;

class XenforoUserSyncServiceTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    private MockInterface $xenforo;

    private XenforoUserSyncService $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        $this->xenforo = Mockery::mock(XenforoService::class);
        // Email sync reads the user separately; these tests only care about groups.
        $this->xenforo->shouldReceive('get_user')
            ->andReturn(['status' => 200, 'body' => ['user' => []]])
            ->byDefault();
        $this->subject = new XenforoUserSyncService($this->xenforo);
    }

    public function test_sync_trooper_skips_when_no_xenforo_account(): void
    {
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')
            ->once()
            ->with($trooper->id)
            ->andReturn(null);

        $this->xenforo->shouldNotReceive('update_user');

        $this->subject->syncTrooper($trooper);
    }

    public function test_sync_trooper_leaves_the_forum_alone_until_the_trooper_is_approved(): void
    {
        $org = $this->createForumOrganization([OrganizationForum::ACTIVE_GROUP_ID => 10]);

        foreach ([MembershipStatus::PENDING, MembershipStatus::DENIED] as $status)
        {
            $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => $status->value]);
            $trooper->organizations()->attach($org->id, ['membership_status' => 'active']);

            $this->xenforo->shouldNotReceive('resolve_user_id_for_trooper');
            $this->xenforo->shouldNotReceive('update_user');

            $this->subject->syncTrooper($trooper);
        }
    }

    public function test_debug_sync_reports_no_write_for_an_unapproved_trooper(): void
    {
        $org = $this->createForumOrganization([OrganizationForum::ACTIVE_GROUP_ID => 10]);
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::PENDING->value]);
        $trooper->organizations()->attach($org->id, ['membership_status' => 'active']);

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldNotReceive('getUserSecondaryGroupIds');

        $this->assertFalse($this->subject->debugSync($trooper)['would_send']);
    }

    public function test_sync_trooper_uses_retired_group_when_global_status_is_retired(): void
    {
        $org = $this->createForumOrganization([
            OrganizationForum::ACTIVE_GROUP_ID => 10,
            OrganizationForum::RETIRED_GROUP_ID => 20,
        ]);
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::RETIRED->value]);
        $trooper->organizations()->attach($org->id, ['membership_status' => 'active']);

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')
            ->once()
            ->andReturn(999);

        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn([10, 99]);
        $this->xenforo->shouldReceive('update_user')
            ->once()
            ->with(999, Mockery::on(function (array $payload)
            {
                $sent = $payload['secondary_group_ids'] ?? null;

                return is_array($sent)
                    && ! in_array(10, $sent, true)  // active TT group removed
                    && in_array(20, $sent, true)    // retired TT group added
                    && in_array(99, $sent, true);   // external group preserved
            }))
            ->andReturn(['status' => 200, 'body' => []]);

        $this->subject->syncTrooper($trooper);
    }

    public function test_sync_trooper_does_not_send_secondary_group_ids_when_api_fails(): void
    {
        $org = $this->createForumOrganization([OrganizationForum::ACTIVE_GROUP_ID => 10]);
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);
        $trooper->organizations()->attach($org->id, ['membership_status' => 'active']);

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn(null);
        $this->xenforo->shouldReceive('update_user')
            ->once()
            ->with(999, Mockery::on(function (array $payload)
            {
                return ! array_key_exists('secondary_group_ids', $payload);
            }))
            ->andReturn(['status' => 200, 'body' => []]);

        $this->subject->syncTrooper($trooper);
    }

    public function test_sync_trooper_does_not_send_secondary_group_ids_when_no_change(): void
    {
        $org = $this->createForumOrganization([OrganizationForum::ACTIVE_GROUP_ID => 10]);
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);
        $trooper->organizations()->attach($org->id, ['membership_status' => 'active']);

        // XenForo already has the TT-managed group — no change needed.
        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn([10]);
        $this->xenforo->shouldReceive('update_user')
            ->once()
            ->with(999, Mockery::on(function (array $payload)
            {
                return ! array_key_exists('secondary_group_ids', $payload);
            }))
            ->andReturn(['status' => 200, 'body' => []]);

        $this->subject->syncTrooper($trooper);
    }

    public function test_sync_trooper_preserves_external_groups_when_change_needed(): void
    {
        $org = $this->createForumOrganization([OrganizationForum::ACTIVE_GROUP_ID => 10]);
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);
        $trooper->organizations()->attach($org->id, ['membership_status' => 'active']);

        // XenForo has external group 99 (not TT-managed) and no TT group.
        // TT wants group 10. Change IS needed — group 99 must be preserved.
        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn([99]);
        $this->xenforo->shouldReceive('update_user')
            ->once()
            ->with(999, Mockery::on(function (array $payload)
            {
                $sent = $payload['secondary_group_ids'] ?? null;

                return is_array($sent)
                    && in_array(99, $sent, true)   // external group preserved
                    && in_array(10, $sent, true);  // TT group added
            }))
            ->andReturn(['status' => 200, 'body' => []]);

        $this->subject->syncTrooper($trooper);
    }

    public function test_desired_group_ids_includes_all_ancestor_groups(): void
    {
        // Three-level hierarchy: club → garrison → squad
        $club = $this->createForumOrganization([
            Organization::TYPE => OrganizationType::ORGANIZATION,
            OrganizationForum::ACTIVE_GROUP_ID => 100,
        ]);
        $garrison = $this->createForumOrganization([
            Organization::TYPE => OrganizationType::REGION,
            Organization::PARENT_ID => $club->id,
            OrganizationForum::ACTIVE_GROUP_ID => 200,
        ]);
        $squad = $this->createForumOrganization([
            Organization::TYPE => OrganizationType::UNIT,
            Organization::PARENT_ID => $garrison->id,
            OrganizationForum::ACTIVE_GROUP_ID => 300,
        ]);

        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);
        $trooper->organizations()->attach($squad->id, ['membership_status' => 'active']);

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn([]);

        $debug = $this->subject->debugSync($trooper);

        $this->assertContains(300, $debug['desired_managed'], 'Squad group missing');
        $this->assertContains(200, $debug['desired_managed'], 'Garrison group missing');
        $this->assertContains(100, $debug['desired_managed'], 'Club group missing');
    }

    public function test_retired_global_status_removes_active_assignment_groups(): void
    {
        $club = $this->createForumOrganization([
            Organization::TYPE => OrganizationType::ORGANIZATION,
            OrganizationForum::ACTIVE_GROUP_ID => 100,
            OrganizationForum::RETIRED_GROUP_ID => 200,
        ]);
        $unit = $this->createForumOrganization([
            Organization::TYPE => OrganizationType::UNIT,
            Organization::PARENT_ID => $club->id,
            OrganizationForum::ACTIVE_GROUP_ID => 300,
        ]);

        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::RETIRED->value]);
        TrooperAssignment::factory()
            ->forTrooper($trooper)
            ->forOrganization($unit)
            ->asMember()
            ->create();

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn([100, 300]);

        $debug = $this->subject->debugSync($trooper);

        $this->assertContains(200, $debug['desired_managed'], 'Retired club group missing');
        $this->assertNotContains(100, $debug['desired_managed'], 'Active club group should be removed');
        $this->assertNotContains(300, $debug['desired_managed'], 'Active unit group should be removed');
    }

    public function test_debug_sync_returns_null_xenforo_user_id_when_unlinked(): void
    {
        $trooper = Trooper::factory()->create();

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(null);

        $debug = $this->subject->debugSync($trooper);

        $this->assertNull($debug['xenforo_user_id']);
        $this->assertFalse($debug['would_send']);
    }

    public function test_sync_trooper_takes_the_email_address_from_the_forum(): void
    {
        $trooper = Trooper::factory()->create([
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value,
            Trooper::EMAIL => 'old@example.test',
            Trooper::EMAIL_VERIFIED_AT => null,
        ]);

        $this->xenforo->shouldReceive('get_user')
            ->with(999)
            ->andReturn(['status' => 200, 'body' => ['user' => ['email' => 'new@example.test']]]);
        $this->sentPayload($trooper);

        $trooper->refresh();
        $this->assertSame('new@example.test', $trooper->email);
        $this->assertNotNull($trooper->email_verified_at);
    }

    public function test_sync_trooper_keeps_the_email_address_when_the_forum_user_cannot_be_read(): void
    {
        $trooper = Trooper::factory()->create([
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value,
            Trooper::EMAIL => 'old@example.test',
        ]);

        $this->xenforo->shouldReceive('get_user')
            ->andReturn(['status' => 500, 'body' => ['user' => ['email' => 'new@example.test']]]);
        $this->sentPayload($trooper);

        $this->assertSame('old@example.test', $trooper->refresh()->email);
    }

    public function test_sync_trooper_logs_a_rejected_update(): void
    {
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('update_user')->andReturn(['status' => 403, 'body' => []]);

        Log::shouldReceive('warning')->once()->with('Failed to sync trooper to XenForo user', [
            'trooper_id' => $trooper->id,
            'xenforo_user_id' => 999,
            'status' => 403,
        ]);

        $this->subject->syncTrooper($trooper);
    }

    public function test_sync_trooper_sends_profile_fields_and_leaves_groups_alone_when_none_are_mapped(): void
    {
        $club = Organization::factory()->create([Organization::NAME => 'Club B']);
        $other_club = Organization::factory()->create([Organization::NAME => 'Club A']);
        $left_club = Organization::factory()->create([Organization::NAME => 'Club C']);
        $trooper = Trooper::factory()->create([
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value,
            Trooper::LEGAL_NAME => 'Legal Name',
        ]);
        $trooper->organizations()->attach($club->id, ['membership_status' => 'active']);
        $trooper->organizations()->attach($other_club->id, ['membership_status' => 'reserve']);
        $trooper->organizations()->attach($left_club->id, ['membership_status' => 'retired']);

        $this->xenforo->shouldNotReceive('getUserSecondaryGroupIds');

        $this->assertSame([
            'custom_fields[trackerid]' => (string) $trooper->id,
            'custom_fields[fullname]' => 'Legal Name',
            'custom_fields[organizations]' => 'Club A, Club B',
        ], $this->sentPayload($trooper));
    }

    public function test_sync_trooper_falls_back_to_the_display_name(): void
    {
        $trooper = Trooper::factory()->create([
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value,
            Trooper::LEGAL_NAME => '  ',
            Trooper::DISPLAY_NAME => 'Display Name',
        ]);

        $this->assertSame('Display Name', $this->sentPayload($trooper)['custom_fields[fullname]']);
    }

    public function test_sync_trooper_gives_a_reserve_member_the_reserve_group(): void
    {
        $org = $this->createForumOrganization([
            OrganizationForum::ACTIVE_GROUP_ID => 10,
            OrganizationForum::RESERVE_GROUP_ID => 11,
        ]);
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);
        $trooper->organizations()->attach($org->id, ['membership_status' => 'reserve']);

        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn([10]);

        $this->assertSame([11], $this->sentPayload($trooper)['secondary_group_ids']);
    }

    public function test_sync_trooper_uses_the_chosen_costume_for_the_member_id(): void
    {
        [$trooper, $costumes] = $this->trooperWithCostumes(['TK', 'DZ']);
        $trooper->update([Trooper::DISPLAY_COSTUME_ID => $costumes['TK']->id]);

        $this->assertSame('TK12345', $this->sentPayload($trooper->fresh())['custom_fields[tkid]']);
    }

    public function test_sync_trooper_without_a_chosen_costume_uses_the_first_prefix_alphabetically(): void
    {
        [$trooper] = $this->trooperWithCostumes(['TK', 'DZ']);

        $this->assertSame('DZ12345', $this->sentPayload($trooper)['custom_fields[tkid]']);
    }

    public function test_sync_trooper_sends_no_member_id_without_an_identifier(): void
    {
        [$trooper] = $this->trooperWithCostumes(['TK'], identifier: null);

        $this->assertArrayNotHasKey('custom_fields[tkid]', $this->sentPayload($trooper));
    }

    public function test_debug_sync_reports_the_change_a_sync_would_make(): void
    {
        $org = $this->createForumOrganization([OrganizationForum::ACTIVE_GROUP_ID => 10]);
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);
        $trooper->organizations()->attach($org->id, ['membership_status' => 'active']);

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn([99]);
        $this->xenforo->shouldNotReceive('update_user');

        $debug = $this->subject->debugSync($trooper);

        $this->assertSame([99], $debug['current_preserved']);
        $this->assertSame([99, 10], $debug['computed_result']);
        $this->assertTrue($debug['would_send']);
    }

    public function test_debug_sync_reports_no_write_when_the_groups_cannot_be_read(): void
    {
        $this->createForumOrganization([OrganizationForum::ACTIVE_GROUP_ID => 10]);
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn(null);

        $debug = $this->subject->debugSync($trooper);

        $this->assertNull($debug['computed_result']);
        $this->assertFalse($debug['would_send']);
    }

    /**
     * @return array<string, array{0: string, 1: ?int, 2: array<int, int>}>
     */
    public static function memberships_with_an_assignment(): array
    {
        return [
            'retired' => ['retired', null, [12]],
            'reserve with its own group' => ['reserve', 11, [11]],
            'reserve without one keeps the active group' => ['reserve', null, [10]],
        ];
    }

    /**
     * @param  array<int, int>  $expected
     */
    #[DataProvider('memberships_with_an_assignment')]
    public function test_the_club_membership_status_applies_to_assignments_in_that_club(
        string $status,
        ?int $reserve_group_id,
        array $expected,
    ): void {
        $club = $this->createForumOrganization([
            Organization::TYPE => OrganizationType::ORGANIZATION,
            OrganizationForum::ACTIVE_GROUP_ID => 10,
            OrganizationForum::RESERVE_GROUP_ID => $reserve_group_id,
            OrganizationForum::RETIRED_GROUP_ID => 12,
        ]);
        $unit = $this->createForumOrganization([
            Organization::TYPE => OrganizationType::UNIT,
            Organization::PARENT_ID => $club->id,
        ]);
        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(999);
        $this->xenforo->shouldReceive('getUserSecondaryGroupIds')->andReturn([]);

        foreach ([$club, $unit] as $assigned_to)
        {
            $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);
            $trooper->organizations()->attach($club->id, ['membership_status' => $status]);
            TrooperAssignment::factory()->forTrooper($trooper)->forOrganization($assigned_to)->asMember()->create();

            $this->assertSame($expected, $this->subject->debugSync($trooper->fresh())['desired_managed']);
        }
    }

    /**
     * Sync a trooper linked to forum user 999 and return what was written to the forum.
     *
     * @return array<string, mixed>
     */
    private function sentPayload(Trooper $trooper): array
    {
        $sent = [];

        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->with($trooper->id)->andReturn(999);
        $this->xenforo->shouldReceive('update_user')
            ->once()
            ->andReturnUsing(function (int $user_id, array $payload) use (&$sent): array
            {
                $sent = $payload;

                return ['status' => 200, 'body' => []];
            });

        $this->subject->syncTrooper($trooper);

        return $sent;
    }

    /**
     * @param  array<int, string>  $prefixes
     * @return array{0: Trooper, 1: array<string, TrooperCostume>}
     */
    private function trooperWithCostumes(array $prefixes, ?string $identifier = '12345'): array
    {
        $club = Organization::factory()->create();
        $trooper = Trooper::factory()->create([Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE->value]);
        $trooper->organizations()->attach($club->id, ['membership_status' => 'active', 'identifier' => $identifier]);

        $costumes = [];
        foreach ($prefixes as $prefix)
        {
            $costumes[$prefix] = TrooperCostume::factory()
                ->forTrooper($trooper)
                ->forOrganizationCostume(OrganizationCostume::factory()->forOrganization($club)->withPrefix($prefix)->create())
                ->create();
        }

        return [$trooper, $costumes];
    }
}
