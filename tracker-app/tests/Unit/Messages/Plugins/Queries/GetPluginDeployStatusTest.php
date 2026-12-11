<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Plugins\Queries;

use App\Messages\Plugins\Queries\GetPluginDeployStatus;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GetPluginDeployStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        @mkdir($this->plugin_deploy_path, 0775, true);
        Carbon::setTestNow('2026-12-11 03:00:00');
    }

    public function test_handle_reports_nothing_when_no_deploy_was_asked_for(): void
    {
        $status = (new GetPluginDeployStatus)->handle();

        $this->assertNull($status['requested_at']);
        $this->assertNull($status['running_since']);
        $this->assertNull($status['finished_at']);
        $this->assertNull($status['succeeded']);
        $this->assertNull($status['log']);
        $this->assertNull($status['runner_seen_at']);
    }

    public function test_handle_reads_a_waiting_request(): void
    {
        $this->write('deploy-requested.json', '{"requested_at":"2026-12-11T02:58:00+00:00"}');
        $this->write('deploy-runner-seen', '', now()->subMinute());

        $status = (new GetPluginDeployStatus)->handle();

        $this->assertSame('2026-12-11 02:58:00', $status['requested_at']->toDateTimeString());
        $this->assertSame('2026-12-11 02:59:00', $status['runner_seen_at']->toDateTimeString());
    }

    public function test_handle_reads_a_running_deploy(): void
    {
        $this->write('deploy-running', '{}', now()->subMinutes(2));

        $status = (new GetPluginDeployStatus)->handle();

        $this->assertSame('2026-12-11 02:58:00', $status['running_since']->toDateTimeString());
    }

    public function test_handle_ignores_a_run_that_was_cut_off(): void
    {
        $this->write('deploy-running', '{}', now()->subMinutes(45));

        $this->assertNull((new GetPluginDeployStatus)->handle()['running_since']);
    }

    public function test_handle_reads_a_failed_run_and_the_end_of_its_output(): void
    {
        $this->write('deploy-result.json', '{"finished_at":"2026-12-11T02:50:00Z","exit_code":1}');
        $lines = array_map(fn (int $n): string => "line {$n}", range(1, 60));
        $this->write('deploy.log', implode("\n", $lines)."\n");

        $status = (new GetPluginDeployStatus)->handle();

        $this->assertSame('2026-12-11 02:50:00', $status['finished_at']->toDateTimeString());
        $this->assertFalse($status['succeeded']);
        $this->assertStringStartsWith('line 21', $status['log']);
        $this->assertStringEndsWith('line 60', $status['log']);
    }

    public function test_handle_reads_a_run_that_succeeded(): void
    {
        $this->write('deploy-result.json', '{"finished_at":"2026-12-11T02:50:00Z","exit_code":0}');

        $this->assertTrue((new GetPluginDeployStatus)->handle()['succeeded']);
    }

    private function write(string $name, string $content, ?Carbon $modified = null): void
    {
        $file = $this->plugin_deploy_path.'/'.$name;
        file_put_contents($file, $content);

        if ($modified !== null)
        {
            touch($file, $modified->getTimestamp());
        }
    }
}
