<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Admin\Plugins\Commands;

use App\Messages\Plugins\Commands\RequestPluginDeploy;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesMessages;
use Tests\TestCase;

class RequestPluginDeployControllerTest extends TestCase
{
    use FakesMessages;
    use RefreshDatabase;

    public function test_invoke_asks_the_server_to_deploy_plugin_changes(): void
    {
        $messages = $this->fakeMessages([RequestPluginDeploy::class => null]);
        $trooper = Trooper::factory()->asSystemOwner()->create();

        $response = $this->actingAs($trooper)->post(route('admin.plugins.request-deploy'));

        $response->assertRedirect(route('admin.plugins.index'));
        $response->assertSessionHas('success', 'Plugin changes will deploy within a minute.');
        $messages->assertCalled(RequestPluginDeploy::class);
    }

    public function test_invoke_is_forbidden_for_staff_officers(): void
    {
        $trooper = Trooper::factory()->asStaffOfficer()->create();

        $response = $this->actingAs($trooper)->post(route('admin.plugins.request-deploy'));

        $this->assertContains($response->status(), [302, 403]);
        $this->assertFileDoesNotExist($this->plugin_deploy_path.'/deploy-requested.json');
    }
}
