<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Admin\Troopers\Pages;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * @see \App\Http\Controllers\Admin\Troopers\Pages\ShowMergeTroopersFormController
 */
class ShowMergeTroopersFormControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoke_requires_authentication(): void
    {
        $this->get(route('admin.troopers.merge.create'))
            ->assertRedirect(route('auth.login'));
    }

    #[DataProvider('notSystemOwners')]
    public function test_invoke_is_forbidden_below_system_owner(string $state): void
    {
        $actor = Trooper::factory()->{$state}()->create();

        $this->actingAs($actor)
            ->get(route('admin.troopers.merge.create'))
            ->assertForbidden();
    }

    public function test_invoke_renders_merge_page_for_system_owner(): void
    {
        $owner = Trooper::factory()->asSystemOwner()->create();

        $this->actingAs($owner)
            ->get(route('admin.troopers.merge.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/troopers/MergeTroopers'));
    }

    public static function notSystemOwners(): array
    {
        return [
            'member' => ['asMember'],
            'moderator' => ['asModerator'],
            'staff officer' => ['asStaffOfficer'],
        ];
    }
}
