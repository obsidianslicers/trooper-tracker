<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Admin\Troopers\Commands;

use App\Jobs\MergeTroopersJob;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * @see \App\Http\Controllers\Admin\Troopers\Commands\MergeTroopersController
 */
class MergeTroopersControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoke_requires_authentication(): void
    {
        Bus::fake();

        $this->post(route('admin.troopers.merge.store'), $this->payload())
            ->assertRedirect(route('auth.login'));

        Bus::assertNotDispatched(MergeTroopersJob::class);
    }

    #[DataProvider('notSystemOwners')]
    public function test_invoke_is_forbidden_below_system_owner(string $state): void
    {
        Bus::fake();
        $actor = Trooper::factory()->{$state}()->create();

        $this->actingAs($actor)
            ->post(route('admin.troopers.merge.store'), $this->payload())
            ->assertForbidden();

        Bus::assertNotDispatched(MergeTroopersJob::class);
    }

    public function test_invoke_queues_the_merge_and_returns_to_the_form(): void
    {
        Bus::fake();
        $owner = Trooper::factory()->asSystemOwner()->create();
        $source = Trooper::factory()->asActive()->create();
        $target = Trooper::factory()->asActive()->create();

        $this->actingAs($owner)
            ->post(route('admin.troopers.merge.store'), [
                'source_trooper_id' => $source->id,
                'target_trooper_id' => $target->id,
            ])
            ->assertRedirect(route('admin.troopers.merge.create'))
            ->assertSessionHas('success', 'Troopers are currently being merged.');

        Bus::assertDispatched(
            MergeTroopersJob::class,
            fn (MergeTroopersJob $job): bool => $job->source_trooper->is($source)
                && $job->target_trooper->is($target)
        );
    }

    public function test_invoke_rejects_merging_a_trooper_into_itself(): void
    {
        Bus::fake();
        $owner = Trooper::factory()->asSystemOwner()->create();
        $trooper = Trooper::factory()->asActive()->create();

        $this->actingAs($owner)
            ->from(route('admin.troopers.merge.create'))
            ->post(route('admin.troopers.merge.store'), [
                'source_trooper_id' => $trooper->id,
                'target_trooper_id' => $trooper->id,
            ])
            ->assertRedirect(route('admin.troopers.merge.create'))
            ->assertSessionHasErrors('target_trooper_id');

        Bus::assertNotDispatched(MergeTroopersJob::class);
    }

    public static function notSystemOwners(): array
    {
        return [
            'member' => ['asMember'],
            'moderator' => ['asModerator'],
            'staff officer' => ['asStaffOfficer'],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function payload(): array
    {
        return [
            'source_trooper_id' => Trooper::factory()->asActive()->create()->id,
            'target_trooper_id' => Trooper::factory()->asActive()->create()->id,
        ];
    }
}
