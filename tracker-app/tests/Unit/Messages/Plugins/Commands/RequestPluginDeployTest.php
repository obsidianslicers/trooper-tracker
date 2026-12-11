<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Plugins\Commands;

use App\Messages\Plugins\Commands\RequestPluginDeploy;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RequestPluginDeployTest extends TestCase
{
    public function test_handle_leaves_a_request_for_the_server(): void
    {
        Carbon::setTestNow('2026-12-11 02:30:00');

        (new RequestPluginDeploy)->handle();

        $request = json_decode(
            (string) file_get_contents($this->plugin_deploy_path.'/deploy-requested.json'),
            true
        );
        $this->assertSame('2026-12-11T02:30:00+00:00', $request['requested_at']);
    }

    public function test_handle_keeps_the_first_request_time_when_asked_again(): void
    {
        Carbon::setTestNow('2026-12-11 02:30:00');
        (new RequestPluginDeploy)->handle();

        Carbon::setTestNow('2026-12-11 02:31:00');
        (new RequestPluginDeploy)->handle();

        $request = json_decode(
            (string) file_get_contents($this->plugin_deploy_path.'/deploy-requested.json'),
            true
        );
        $this->assertSame('2026-12-11T02:30:00+00:00', $request['requested_at']);
    }
}
