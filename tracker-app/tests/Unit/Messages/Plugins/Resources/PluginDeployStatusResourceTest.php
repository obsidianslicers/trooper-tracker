<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Plugins\Resources;

use App\Messages\Plugins\Resources\PluginDeployStatusResource;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PluginDeployStatusResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-11 15:00:00');
    }

    public function test_to_array_is_idle_with_nothing_asked_for(): void
    {
        $this->assertSame(
            ['state' => 'idle', 'message' => null, 'last_run' => null, 'is_runner_missing' => false],
            $this->toArray([])
        );
    }

    public function test_to_array_shows_a_waiting_request(): void
    {
        $row = $this->toArray([
            'requested_at' => now()->subMinute(),
            'runner_seen_at' => now()->subMinute(),
        ]);

        $this->assertSame('requested', $row['state']);
        $this->assertSame(
            'Requested at 2:59pm. The server starts it within a minute.',
            $row['message']
        );
        $this->assertFalse($row['is_runner_missing']);
    }

    public function test_to_array_warns_when_the_server_never_picks_requests_up(): void
    {
        $this->assertTrue($this->toArray(['requested_at' => now()])['is_runner_missing']);
        $this->assertTrue($this->toArray([
            'requested_at' => now(),
            'runner_seen_at' => now()->subMinutes(11),
        ])['is_runner_missing']);
    }

    public function test_to_array_shows_a_running_deploy(): void
    {
        $row = $this->toArray(['running_since' => now()->subMinutes(2)]);

        $this->assertSame('running', $row['state']);
        $this->assertSame('Deploying plugin changes since 2:58pm.', $row['message']);
        $this->assertFalse($row['is_runner_missing']);
    }

    public function test_to_array_shows_a_failed_run_with_its_output(): void
    {
        $row = $this->toArray([
            'finished_at' => Carbon::parse('2026-12-10 21:05:00'),
            'succeeded' => false,
            'log' => 'Composer could not install it.',
        ]);

        $this->assertSame([
            'succeeded' => false,
            'text' => 'Last deploy failed Dec 10, 2026 9:05pm. Its output is below.',
            'log' => 'Composer could not install it.',
        ], $row['last_run']);
    }

    public function test_to_array_shows_a_run_that_succeeded_without_its_output(): void
    {
        $row = $this->toArray([
            'finished_at' => Carbon::parse('2026-12-10 21:05:00'),
            'succeeded' => true,
            'log' => 'All good.',
        ]);

        $this->assertSame([
            'succeeded' => true,
            'text' => 'Last deploy finished Dec 10, 2026 9:05pm.',
            'log' => null,
        ], $row['last_run']);
    }

    /**
     * @param  array<string, mixed>  $status
     * @return array<string, mixed>
     */
    private function toArray(array $status): array
    {
        $status += [
            'requested_at' => null,
            'running_since' => null,
            'finished_at' => null,
            'succeeded' => null,
            'log' => null,
            'runner_seen_at' => null,
        ];

        return (new PluginDeployStatusResource($status))->toArray(new Request);
    }
}
