<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api\Pages;

use App\Messages\Api\PageData\PublicRosterPageData;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\EventType;
use App\Models\EventUpload;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShowPublicApiControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_trooper_history_leaves_out_events_whose_type_does_not_count(): void
    {
        $trooper = Trooper::factory()->create();
        $uncounted = EventType::factory()->uncounted()->create();

        foreach ([EventType::idNamed('Regular'), $uncounted->id] as $type)
        {
            $event = Event::factory()->asClosed()->create([Event::EVENT_TYPE_ID => $type]);
            $shift = EventShift::factory()->forEvent($event)->create();
            EventTrooper::factory()->forEventShift($shift)->forTrooper($trooper)->asAttended()->create();
        }

        $response = $this->get(route('api.public', ['trooperid' => $trooper->id]));

        $response->assertOk();
        $response->assertJsonPath('0.troopCount', 1);
    }

    public function test_roster_returns_empty_roster_when_org_not_found(): void
    {
        $response = $this->get(route('api.public', ['roster' => '', 'org' => 9999]));

        $response->assertOk();
        $response->assertSee('No members to display.');
    }

    public function test_roster_returns_html_with_active_member_names(): void
    {
        $org = Organization::factory()->create();
        $trooper = Trooper::factory()->asActive()->withDisplayName('Test Member')->create();

        TrooperAssignment::factory()
            ->forTrooper($trooper)
            ->forOrganization($org)
            ->asMember()
            ->create();

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id]));

        $response->assertOk();
        $response->assertSee('Test Member');
    }

    public function test_roster_does_not_show_non_members(): void
    {
        $org = Organization::factory()->create();
        $trooper = Trooper::factory()->asActive()->withDisplayName('Non Member')->create();

        TrooperAssignment::factory()
            ->forTrooper($trooper)
            ->forOrganization($org)
            ->create();

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id]));

        $response->assertOk();
        $response->assertDontSee('Non Member');
    }

    public function test_roster_caches_response_after_first_request(): void
    {
        $org = Organization::factory()->create();

        $this->get(route('api.public', ['roster' => '', 'org' => $org->id]));

        $this->assertTrue(Cache::has(PublicRosterPageData::cacheKey($org->id)));
    }

    public function test_roster_returns_cached_roster_on_subsequent_requests(): void
    {
        $org = Organization::factory()->create();

        Cache::put(PublicRosterPageData::cacheKey($org->id), [
            'command_staff' => [],
            'members' => [['name' => 'Cached Member', 'identifier' => 'TK1', 'photo' => null]],
        ], 86400);

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id]));

        $response->assertOk();
        $response->assertSee('Cached Member - TK1');
    }

    public function test_roster_does_not_cache_missing_org_response(): void
    {
        $this->get(route('api.public', ['roster' => '', 'org' => 9999]));

        $this->assertFalse(Cache::has(PublicRosterPageData::cacheKey(9999)));
    }

    public function test_roster_places_moderators_in_staff_section(): void
    {
        $org = Organization::factory()->create();
        $trooper = Trooper::factory()->asActive()->withDisplayName('Staff Member')->create();

        TrooperAssignment::factory()
            ->forTrooper($trooper)
            ->forOrganization($org)
            ->asMember()
            ->asModerator()
            ->create();

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id]));

        $response->assertOk();
        $response->assertSeeInOrder(['Leadership, Liaisons, and Unit Staff', 'Staff Member']);
    }

    public function test_roster_places_administrators_in_staff_section(): void
    {
        $org = Organization::factory()->create();
        $trooper = Trooper::factory()->asActive()->asSystemOwner()->withDisplayName('Admin Member')->create();

        TrooperAssignment::factory()
            ->forTrooper($trooper)
            ->forOrganization($org)
            ->asMember()
            ->create();

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id]));

        $response->assertOk();
        $response->assertSeeInOrder(['Leadership, Liaisons, and Unit Staff', 'Admin Member']);
    }

    public function test_photos_skip_uploads_whose_files_are_missing(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('uploads/events/1/originals/kept.jpg', 'x');
        $kept = $this->photo('uploads/events/1/originals/kept.jpg');
        $this->photo('uploads/events/1/originals/gone.jpg');

        $response = $this->get(route('api.public', ['photos' => 1, 'amount' => 5]));

        $response->assertOk();
        $response->assertJsonCount(1, '0');
        $response->assertJsonPath('0.0.troopID', $kept->event_id);
        $response->assertJsonPath('0.0.imageUrl', Storage::url('uploads/events/1/originals/kept.jpg'));
    }

    public function test_photo_slideshow_uses_the_stored_image_url(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('uploads/events/1/originals/kept.jpg', 'x');
        $this->photo('uploads/events/1/originals/kept.jpg');

        $response = $this->get(route('api.public', ['photos' => 1, 'amount' => 5, 'slideshow' => 1]));

        $response->assertOk();
        $response->assertSee(Storage::url('uploads/events/1/originals/kept.jpg'), false);
        $response->assertDontSee('images/uploads/resize', false);
    }

    public function test_photo_slideshow_uses_the_legacy_resized_copy_when_present(): void
    {
        Storage::fake('legacy_uploads');
        Storage::disk('legacy_uploads')->put('2019-old.jpeg', 'x');
        Storage::disk('legacy_uploads')->put('resize/2019-old.jpg', 'x');
        $this->photo('2019-old.jpeg');

        $response = $this->get(route('api.public', ['photos' => 1, 'amount' => 5, 'slideshow' => 1]));

        $response->assertSee(url('images/uploads/resize/2019-old.jpg'), false);
    }

    public function test_roster_json_returns_members_with_name_identifier_and_photo(): void
    {
        $org = Organization::factory()->create();
        $this->cacheRoster($org, members: [
            ['name' => 'Test Member', 'identifier' => 'TK1', 'photo' => 'https://example.com/tk.jpg'],
        ]);

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id, 'format' => 'json']));

        $response->assertOk();
        $response->assertExactJson([
            'command_staff' => [],
            'members' => [
                ['name' => 'Test Member', 'identifier' => 'TK1', 'photo' => 'https://example.com/tk.jpg'],
            ],
        ]);
    }

    public function test_roster_json_places_moderators_and_administrators_in_command_staff(): void
    {
        $org = Organization::factory()->create();
        $moderator = Trooper::factory()->asActive()->withDisplayName('Staff Member')->create();
        $admin = Trooper::factory()->asActive()->asSystemOwner()->withDisplayName('Admin Member')->create();
        $member = Trooper::factory()->asActive()->withDisplayName('Plain Member')->create();

        TrooperAssignment::factory()->forTrooper($moderator)->forOrganization($org)->asMember()->asModerator()->create();
        TrooperAssignment::factory()->forTrooper($admin)->forOrganization($org)->asMember()->create();
        TrooperAssignment::factory()->forTrooper($member)->forOrganization($org)->asMember()->create();

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id, 'format' => 'json']));

        $response->assertOk();
        $this->assertEqualsCanonicalizing(
            ['Admin Member', 'Staff Member'],
            array_column($response->json('command_staff'), 'name'),
        );
        $this->assertSame(['Plain Member'], array_column($response->json('members'), 'name'));
    }

    public function test_roster_json_gives_a_member_without_a_photo_the_placeholder(): void
    {
        $org = Organization::factory()->create();
        $this->cacheRoster($org, members: [['name' => 'No Photo', 'identifier' => '', 'photo' => null]]);

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id, 'format' => 'json']));

        $response->assertJsonPath('members.0.photo', url('images/tk_head.jpg'));
        $response->assertJsonPath('members.0.identifier', '');
    }

    public function test_roster_json_does_not_escape_names(): void
    {
        $org = Organization::factory()->create();
        $this->cacheRoster($org, command_staff: [
            ['name' => "O'Brien & Co", 'identifier' => 'TK<1>', 'photo' => null],
        ]);

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id, 'format' => 'json']));

        $response->assertJsonPath('command_staff.0.name', "O'Brien & Co");
        $response->assertJsonPath('command_staff.0.identifier', 'TK<1>');
    }

    public function test_roster_json_returns_empty_lists_when_org_not_found(): void
    {
        $response = $this->get(route('api.public', ['roster' => '', 'org' => 9999, 'format' => 'json']));

        $response->assertOk();
        $response->assertExactJson(['command_staff' => [], 'members' => []]);
    }

    public function test_roster_without_json_format_is_still_html(): void
    {
        $org = Organization::factory()->create();
        $this->cacheRoster($org, members: [['name' => 'Html Member', 'identifier' => '', 'photo' => null]]);

        $response = $this->get(route('api.public', ['roster' => '', 'org' => $org->id]));

        $response->assertOk();
        $this->assertStringStartsWith('text/html', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<div class="member">', false);
        $response->assertSee(url('images/tk_head.jpg'), false);
    }

    private function photo(string $path): EventUpload
    {
        return EventUpload::factory()->create([
            EventUpload::IMAGE_PATH_LG => $path,
            EventUpload::IMAGE_PATH_SM => $path,
            EventUpload::IS_ADMINISTRATIVE => false,
        ]);
    }

    /**
     * @param  list<array{name: string, identifier: string, photo: string|null}>  $command_staff
     * @param  list<array{name: string, identifier: string, photo: string|null}>  $members
     */
    private function cacheRoster(Organization $org, array $command_staff = [], array $members = []): void
    {
        Cache::put(PublicRosterPageData::cacheKey($org->id), [
            'command_staff' => $command_staff,
            'members' => $members,
        ], PublicRosterPageData::CACHE_SECONDS);
    }
}
