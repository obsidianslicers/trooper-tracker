<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Jobs\MergeTroopersJob;
use App\Messages\Troopers\Commands\Merge\MergeTroopers;
use App\Messages\Troopers\Queries\GetAdministrators;
use App\Models\Trooper;
use App\Notifications\Admin\TroopersMergedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\Concerns\FakesMessages;
use Tests\TestCase;

class MergeTroopersJobTest extends TestCase
{
    use FakesMessages;
    use RefreshDatabase;

    public function test_handle_merges_then_tells_every_administrator(): void
    {
        Notification::fake();
        $source = Trooper::factory()->asActive()->create();
        $target = Trooper::factory()->asActive()->create();
        $owner = Trooper::factory()->asSystemOwner()->create();
        $staff_officer = Trooper::factory()->asStaffOfficer()->create();
        $member = Trooper::factory()->asMember()->create();

        $messages = $this->fakeMessages([
            MergeTroopers::class => null,
            GetAdministrators::class => collect([$owner, $staff_officer]),
        ]);

        $subject = new MergeTroopersJob($source, $target);
        $subject->handle();

        $messages->assertCalled(
            MergeTroopers::class,
            fn (array $params): bool => $params['source_trooper']->is($source)
                && $params['target_trooper']->is($target)
        );
        Notification::assertSentTo([$owner, $staff_officer], TroopersMergedNotification::class);
        Notification::assertNotSentTo($member, TroopersMergedNotification::class);
    }

    public function test_handle_notifies_nobody_when_the_merge_fails(): void
    {
        Notification::fake();
        $owner = Trooper::factory()->asSystemOwner()->create();

        $this->fakeMessages([
            MergeTroopers::class => fn (): never => throw new RuntimeException('merge failed'),
            GetAdministrators::class => collect([$owner]),
        ]);

        $subject = new MergeTroopersJob(Trooper::factory()->create(), Trooper::factory()->create());

        try
        {
            $subject->handle();
            $this->fail('The merge failure should reach the queue so the job is retried.');
        }
        catch (RuntimeException $e)
        {
            $this->assertSame('merge failed', $e->getMessage());
        }

        Notification::assertNothingSent();
    }
}
