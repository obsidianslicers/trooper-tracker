<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Donations\XenforoProfile;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

class XenforoProfileTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    private MockInterface $xenforo;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-1',
        ]);

        $this->xenforo = Mockery::mock(XenforoService::class);
        $this->xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(77);
        $this->trooper = Trooper::factory()->create();
    }

    public function test_upgrade_history_is_asked_of_the_forum_once_for_several_views(): void
    {
        $history = [['total_amount' => 9.5, 'is_active' => true]];
        $this->xenforo->shouldReceive('get_user_upgrade_history')->once()->with(77)->andReturn($history);

        $this->assertSame($history, $this->newRequest()->upgradeHistory($this->trooper));
        $this->assertSame($history, $this->newRequest()->upgradeHistory($this->trooper));
    }

    public function test_upgrade_history_is_asked_again_once_the_cache_expires(): void
    {
        $this->xenforo->shouldReceive('get_user_upgrade_history')->twice()->andReturn([]);

        $this->newRequest()->upgradeHistory($this->trooper);
        $this->travel(XenforoProfile::CACHE_SECONDS + 1)->seconds();
        $this->newRequest()->upgradeHistory($this->trooper);
    }

    public function test_a_failed_forum_call_is_not_kept(): void
    {
        $history = [['total_amount' => 5.0, 'is_active' => false]];
        $this->xenforo->shouldReceive('get_user_upgrade_history')
            ->twice()
            ->andReturn(null, $history);

        $this->assertSame([], $this->newRequest()->upgradeHistory($this->trooper));
        $this->assertSame($history, $this->newRequest()->upgradeHistory($this->trooper));
    }

    public function test_group_banners_are_asked_of_the_forum_once_for_several_views(): void
    {
        $this->xenforo->shouldReceive('get_user_groups')->once()->with(77)->andReturn([
            'userGroups' => [
                ['title' => 'Donor', 'bannerText' => 'Donor', 'isPrimary' => false, 'order' => 2],
                ['title' => 'Member', 'bannerText' => '', 'isPrimary' => true, 'order' => 1],
            ],
        ]);

        $first = $this->newRequest()->groupBanners($this->trooper);
        $second = $this->newRequest()->groupBanners($this->trooper);

        $this->assertSame(['Donor'], $first->pluck('title')->all());
        $this->assertEquals($first, $second);
        $this->assertTrue(Cache::has('xenforo_user_groups:77'));
    }

    /**
     * XenforoProfile is scoped to one request; a new one stands for the next page view.
     */
    private function newRequest(): XenforoProfile
    {
        return new XenforoProfile($this->xenforo);
    }
}
