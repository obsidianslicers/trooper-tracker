<?php

declare(strict_types=1);

namespace Tests\Feature\Database\Seeders\FloridaGarrison;

use App\Enums\EventGuestStatus;
use App\Models\Event;
use App\Models\EventGuest;
use App\Models\EventTrooper;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use Carbon\Carbon;
use Database\Seeders\FloridaGarrison\EventSeeder;
use Database\Seeders\FloridaGarrison\PlaceholderTrooperSeeder;
use Database\Seeders\FloridaGarrison\Support\LegacyGarrison;
use Database\Seeders\FloridaGarrison\TrooperOrganizationSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Seeders\Issues\Concerns\SeedsLegacyTables;
use Tests\TestCase;

/**
 * Another garrison can run the TT1.0 import with its own name, squads and placeholder trooper.
 */
class LegacyGarrisonProfileImportTest extends TestCase
{
    use RefreshDatabase;
    use SeedsLegacyTables;

    private const int LEGACY_SHIFT_ID = 7001;

    private Organization $garrison;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedLegacyWorld();
        $this->garrison = $this->regionOf('501st Legion', 'Midwest Garrison');
    }

    protected function tearDown(): void
    {
        LegacyGarrison::reset();

        parent::tearDown();
    }

    public function test_events_without_a_squad_belong_to_the_profiles_garrison(): void
    {
        $this->useMidwest();
        $this->legacyEvent(self::LEGACY_SHIFT_ID, Carbon::parse('2026-05-02 10:00:00'));

        $this->runEventSeeder();

        $this->assertSame($this->garrison->id, Event::findOrFail(self::LEGACY_SHIFT_ID)->organization_id);
    }

    public function test_placeholder_sign_ups_import_as_named_guests(): void
    {
        $placeholder = Trooper::factory()->asActive()->create();
        $member = Trooper::factory()->asActive()->create();
        $this->legacyTrooper($placeholder);
        $this->legacyTrooper($member);
        $this->useMidwest($placeholder->id);
        $this->legacyEvent(self::LEGACY_SHIFT_ID, Carbon::parse('2026-05-02 10:00:00'));

        $this->placeholderSignUp($placeholder, 'Jane &amp; Kid', status: 0, added_by: $member->id);
        $this->placeholderSignUp($placeholder, 'Jane &amp; Kid', status: 2);
        $this->placeholderSignUp($placeholder, '', status: 4);
        $this->placeholderSignUp($placeholder, 'Bob', status: 1);

        $this->runEventSeeder();

        $guests = EventGuest::query()
            ->where(EventGuest::EVENT_SHIFT_ID, self::LEGACY_SHIFT_ID)
            ->get()
            ->keyBy(EventGuest::NAME);

        $this->assertEqualsCanonicalizing(
            ['Jane & Kid', 'Jane & Kid 2', 'Placeholder', 'Bob'],
            $guests->keys()->all()
        );
        $this->assertSame(EventGuestStatus::GOING, $guests['Jane & Kid']->status);
        $this->assertSame(EventGuestStatus::TENTATIVE, $guests['Jane & Kid 2']->status);
        $this->assertSame(EventGuestStatus::CANCELLED, $guests['Placeholder']->status);
        $this->assertSame(EventGuestStatus::STAND_BY, $guests['Bob']->status);
        $this->assertSame($member->id, $guests['Jane & Kid']->added_by_trooper_id);
        $this->assertFalse(EventTrooper::where(EventTrooper::TROOPER_ID, $placeholder->id)->exists());
    }

    public function test_the_placeholder_trooper_is_removed_after_the_import(): void
    {
        $placeholder = Trooper::factory()->asActive()->create();
        $this->useMidwest($placeholder->id);

        (new PlaceholderTrooperSeeder)->run();

        $this->assertSoftDeleted($placeholder);
    }

    public function test_a_legacy_squad_can_be_the_garrison_itself(): void
    {
        LegacyGarrison::use([
            'name' => 'Midwest Garrison',
            'squads' => [
                'Midwest Garrison' => [
                    'legacy_id' => 5,
                    'logo' => '',
                    'eventForum' => 0,
                    'userGroup' => 0,
                ],
            ],
        ]);

        $moderator = Trooper::factory()->asActive()->create();
        $this->legacyTrooper($moderator, ['squad' => 5, 'p501' => 1, 'tkid' => '1234', 'permissions' => 2]);

        (new TrooperOrganizationSeeder)->run();

        $assignment = TrooperAssignment::query()
            ->where(TrooperAssignment::TROOPER_ID, $moderator->id)
            ->where(TrooperAssignment::ORGANIZATION_ID, $this->garrison->id)
            ->sole();

        $this->assertTrue($assignment->is_member);
        $this->assertTrue($assignment->is_moderator);
    }

    private function useMidwest(?int $placeholder_id = null): void
    {
        LegacyGarrison::use([
            'name' => 'Midwest Garrison',
            'placeholder_id' => $placeholder_id,
            'squads' => [],
        ]);
    }

    private function placeholderSignUp(
        Trooper $placeholder,
        string $note,
        int $status,
        int $added_by = 0,
    ): void {
        DB::table('event_sign_up')->insert([
            'trooperid' => $placeholder->id,
            'troopid' => self::LEGACY_SHIFT_ID,
            'status' => $status,
            'addedby' => $added_by,
            'note' => $note,
            'signuptime' => '2026-04-25 10:00:00',
        ]);
    }

    private function runEventSeeder(): void
    {
        $subject = new EventSeeder;
        Model::unguarded(fn () => $subject->run());
    }
}
