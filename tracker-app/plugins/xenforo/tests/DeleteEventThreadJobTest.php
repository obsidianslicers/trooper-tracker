<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Mockery;
use RuntimeException;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Jobs\DeleteEventThreadJob;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

class DeleteEventThreadJobTest extends TestCase
{
    public function test_handle_deletes_thread_when_xenforo_is_configured(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('delete_thread')
            ->once()
            ->with(321)
            ->andReturn([
                'status' => 204,
                'body' => null,
            ]);

        $subject = new DeleteEventThreadJob(123, 321);

        $subject->handle($xenforo);
    }

    public function test_handle_does_not_call_xenforo_when_not_configured(): void
    {
        config([
            'plugins.xenforo.base_url' => null,
            'plugins.xenforo.api_key' => null,
        ]);

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldNotReceive('delete_thread');

        $subject = new DeleteEventThreadJob(123, 321);

        $subject->handle($xenforo);
    }

    public function test_handle_does_not_call_xenforo_without_a_thread(): void
    {
        $this->configureXenforo();

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldNotReceive('delete_thread');

        (new DeleteEventThreadJob(123, 0))->handle($xenforo);
    }

    public function test_handle_treats_an_already_deleted_thread_as_done(): void
    {
        $this->configureXenforo();
        Log::shouldReceive('warning')->never();

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('delete_thread')->once()->andReturn(['status' => 404, 'body' => null]);

        (new DeleteEventThreadJob(123, 321))->handle($xenforo);
    }

    public function test_handle_logs_a_rejected_delete(): void
    {
        $this->configureXenforo();
        Log::shouldReceive('warning')->once()->with('Failed to delete XenForo thread for deleted event', [
            'event' => 123,
            'thread_id' => 321,
            'status' => 403,
            'body' => ['errors' => []],
        ]);

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('delete_thread')->once()->andReturn(['status' => 403, 'body' => ['errors' => []]]);

        (new DeleteEventThreadJob(123, 321))->handle($xenforo);
    }

    public function test_handle_reports_an_exception_without_failing_the_job(): void
    {
        $this->configureXenforo();
        Exceptions::fake();
        Log::shouldReceive('warning')->once()->with('Exception deleting XenForo thread for deleted event', [
            'event' => 123,
            'thread_id' => 321,
            'error' => 'forum is down',
        ]);

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('delete_thread')->once()->andThrow(new RuntimeException('forum is down'));

        (new DeleteEventThreadJob(123, 321))->handle($xenforo);

        Exceptions::assertReported(RuntimeException::class);
    }

    private function configureXenforo(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);
    }
}
