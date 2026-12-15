<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetMemberContext;

class GetMemberContextTest extends TestCase
{
    use RefreshDatabase;
    use UsesAssistantPlugin;

    private Organization $garrison;

    private Organization $rebels;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableAssistant();
        $legion = Organization::factory()->withName('501st Legion')->create();
        $this->garrison = Organization::factory()->withName('Midwest Garrison')->withParent($legion)->asRegion()->create();
        $this->rebels = Organization::factory()->withName('Rebel Legion')->create();
    }

    public function test_a_moderator_hears_their_clubs_and_the_clubs_they_moderate(): void
    {
        $moderator = Trooper::factory()->asModerator()->withVerifiedEmail()->create();
        TrooperAssignment::factory()->forTrooper($moderator)->forOrganization($this->garrison)->asMember()->asModerator()->create();
        TrooperAssignment::factory()->forTrooper($moderator)->forOrganization($this->rebels)->asMember()->create();

        $subject = GetMemberContext::call(actor: $moderator);

        $this->assertSame('moderator', $subject['role']);
        $this->assertSame(['501st Legion › Midwest Garrison', 'Rebel Legion'], $subject['clubs']);
        $this->assertSame(['501st Legion › Midwest Garrison'], $subject['moderates']);
        $this->assertNull($subject['visitor_until']);
    }

    public function test_a_visitor_hears_when_their_access_ends_and_nothing_they_moderate(): void
    {
        $visitor = Trooper::factory()->asVisitor()->withVerifiedEmail()->create([
            Trooper::VISITOR_EXPIRES_AT => '2027-01-31 12:00:00',
        ]);
        TrooperAssignment::factory()->forTrooper($visitor)->forOrganization($this->rebels)->asModerator()->create();

        $subject = GetMemberContext::call(actor: $visitor);

        $this->assertSame('visitor', $subject['role']);
        $this->assertSame([], $subject['clubs']);
        $this->assertSame([], $subject['moderates']);
        $this->assertSame('January 31, 2027', $subject['visitor_until']);
    }
}
