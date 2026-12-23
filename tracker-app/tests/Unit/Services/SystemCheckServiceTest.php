<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\SystemCheckStatus;
use App\Services\QueueWorkerHeartbeatService;
use App\Services\SystemCheckResult;
use App\Services\SystemCheckService;
use ReflectionMethod;
use Tests\TestCase;

class SystemCheckServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests default QUEUE_CONNECTION to "sync"; these tests exercise the
        // async-worker path, so force a driver that requires a real worker.
        config(['queue.default' => 'database']);
    }

    public function test_returns_fail_when_no_heartbeat_has_been_recorded(): void
    {
        $result = $this->checkQueueWorkerHeartbeat();

        $this->assertSame(SystemCheckStatus::FAIL, $result->status);
    }

    public function test_returns_pass_when_queue_driver_is_sync_regardless_of_heartbeat(): void
    {
        config(['queue.default' => 'sync']);

        $result = $this->checkQueueWorkerHeartbeat();

        $this->assertSame(SystemCheckStatus::PASS, $result->status);
    }

    public function test_returns_pass_when_heartbeat_is_recent(): void
    {
        config([
            'tracker.supervisor_check.heartbeat_warn_minutes' => 3,
            'tracker.supervisor_check.heartbeat_down_minutes' => 10,
        ]);
        app(QueueWorkerHeartbeatService::class)->recordHeartbeat();

        $result = $this->checkQueueWorkerHeartbeat();

        $this->assertSame(SystemCheckStatus::PASS, $result->status);
    }

    public function test_returns_warn_when_heartbeat_exceeds_warn_threshold(): void
    {
        config([
            'tracker.supervisor_check.heartbeat_warn_minutes' => 3,
            'tracker.supervisor_check.heartbeat_down_minutes' => 10,
        ]);
        app(QueueWorkerHeartbeatService::class)->recordHeartbeat();
        $this->travel(5)->minutes();

        $result = $this->checkQueueWorkerHeartbeat();

        $this->assertSame(SystemCheckStatus::WARN, $result->status);
    }

    public function test_returns_fail_when_heartbeat_exceeds_down_threshold(): void
    {
        config([
            'tracker.supervisor_check.heartbeat_warn_minutes' => 3,
            'tracker.supervisor_check.heartbeat_down_minutes' => 10,
        ]);
        app(QueueWorkerHeartbeatService::class)->recordHeartbeat();
        $this->travel(11)->minutes();

        $result = $this->checkQueueWorkerHeartbeat();

        $this->assertSame(SystemCheckStatus::FAIL, $result->status);
    }

    public function test_geocoding_area_row_shows_only_when_the_area_is_set(): void
    {
        config(['tracker.geocode.bounds' => null]);

        $this->assertNull($this->geocodeBoundsRow());
    }

    public function test_geocoding_area_row_passes_a_valid_area(): void
    {
        config(['tracker.geocode.bounds' => '24.3,-87.7,31.1,-79.9']);

        $this->assertSame(SystemCheckStatus::PASS, $this->geocodeBoundsRow()?->status);
    }

    public function test_geocoding_area_row_warns_about_a_malformed_area(): void
    {
        config(['tracker.geocode.bounds' => 'north,south,east,west']);

        $this->assertSame(SystemCheckStatus::WARN, $this->geocodeBoundsRow()?->status);
    }

    private function geocodeBoundsRow(): ?SystemCheckResult
    {
        $subject = app(SystemCheckService::class);
        $method = new ReflectionMethod($subject, 'checkIntegrations');

        return $method->invoke($subject)->first(
            fn (SystemCheckResult $row): bool => str_starts_with($row->label, 'Geocoding area'),
        );
    }

    private function checkQueueWorkerHeartbeat(): SystemCheckResult
    {
        $subject = app(SystemCheckService::class);
        $method = new ReflectionMethod($subject, 'checkQueueWorkerHeartbeat');

        return $method->invoke($subject);
    }
}
