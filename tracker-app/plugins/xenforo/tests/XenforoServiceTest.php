<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\OauthLogin;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

class XenforoServiceTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    public function test_resolve_user_id_for_trooper_returns_null_when_trooper_id_is_null(): void
    {
        $subject = new XenforoService;

        $this->assertNull($subject->resolve_user_id_for_trooper(null));
    }

    public function test_resolve_user_id_for_trooper_returns_provider_id_when_linked(): void
    {
        $trooper = Trooper::factory()->create();

        OauthLogin::factory()->create([
            OauthLogin::TROOPER_ID => $trooper->id,
            OauthLogin::PROVIDER => 'xenforo',
            OauthLogin::PROVIDER_ID => '9876',
        ]);

        $subject = new XenforoService;

        $this->assertSame(9876, $subject->resolve_user_id_for_trooper($trooper->id));
    }

    public function test_create_thread_uses_resolved_user_id_when_not_explicitly_provided(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-1',
            'plugins.xenforo.api_user' => '42',
        ]);

        $trooper = Trooper::factory()->create();

        OauthLogin::factory()->create([
            OauthLogin::TROOPER_ID => $trooper->id,
            OauthLogin::PROVIDER => 'xenforo',
            OauthLogin::PROVIDER_ID => '999',
        ]);

        Auth::login($trooper);

        Http::fake([
            'https://xf.test/api/threads' => Http::response(['ok' => true], 201),
        ]);

        $subject = new XenforoService;

        $result = $subject->create_thread(10, 'Thread', 'Body');

        $this->assertSame(201, $result['status']);
        $this->assertSame(['ok' => true], $result['body']);

        Http::assertSent(function ($request)
        {
            return $request->url() === 'https://xf.test/api/threads'
                && $request->header('XF-Api-Key')[0] === 'key-1'
                && $request->header('XF-Api-User')[0] === '999'
                && ($request['node_id'] ?? null) === 10;
        });
    }

    public function test_create_thread_does_nothing_when_the_forum_is_not_configured(): void
    {
        config([
            'plugins.xenforo.base_url' => '',
            'plugins.xenforo.api_key' => '',
        ]);

        Http::fake();

        $result = (new XenforoService)->create_thread(10, 'Thread', 'Body');

        $this->assertSame(['status' => 0, 'body' => null], $result);
        Http::assertNothingSent();
    }

    public function test_create_thread_uses_explicit_user_and_prefix_and_extra_fields(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-2',
            'plugins.xenforo.api_user' => '42',
        ]);

        Http::fake([
            'https://xf.test/api/threads' => Http::response(['thread_id' => 123], 200),
        ]);

        $subject = new XenforoService;

        $result = $subject->create_thread(11, 'Post', 'Msg', 555, 3, ['custom' => 'value']);

        $this->assertSame(200, $result['status']);
        $this->assertSame(['thread_id' => 123], $result['body']);

        Http::assertSent(function ($request)
        {
            return $request->header('XF-Api-User')[0] === '555'
                && ($request['prefix_id'] ?? null) === 3
                && ($request['custom'] ?? null) === 'value';
        });
    }

    public function test_get_user_groups_returns_payload_for_configured_user(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
            'plugins.xenforo.api_user' => '42',
        ]);

        Http::fake([
            '*' => Http::response([
                'userId' => 15802,
                'userGroups' => [
                    [
                        'groupID' => 1,
                        'title' => 'Primary',
                        'bannerText' => '<span>Primary</span>',
                        'order' => 10,
                        'isPrimary' => true,
                    ],
                ],
            ], 200),
        ]);

        $subject = new XenforoService;

        $result = $subject->get_user_groups(15802);

        $this->assertIsArray($result);
        $this->assertSame(15802, $result['userId']);
        $this->assertCount(1, $result['userGroups']);
    }

    public function test_get_all_user_groups_normalizes_and_sorts_groups(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake([
            'https://xf.test/index.php?api/user-groups' => Http::response([
                'userGroups' => [
                    ['groupID' => 4, 'title' => 'Moderating'],
                    ['groupID' => 20, 'title' => 'Event Coordinators'],
                    ['groupID' => 0, 'title' => 'Broken'],
                    'not-a-group',
                ],
            ], 200),
        ]);

        $subject = new XenforoService;

        $this->assertSame([
            ['id' => 20, 'title' => 'Event Coordinators', 'banner_image_url' => null],
            ['id' => 4, 'title' => 'Moderating', 'banner_image_url' => null],
        ], $subject->getAllUserGroups());
    }

    public function test_get_all_user_groups_extracts_banner_image_urls(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake([
            'https://xf.test/index.php?api/user-groups' => Http::response([
                'userGroups' => [
                    $this->bannerGroup(1, 'A Absolute', '<img src="https://cdn.test/a.png">'),
                    $this->bannerGroup(2, 'B Relative', '<img src="data/assets/b.png" />'),
                    $this->bannerGroup(3, 'C Text', '<span class="userBanner">C</span>'),
                    $this->bannerGroup(4, 'D Script', '<img src="javascript:alert(1)">'),
                ],
            ], 200),
        ]);

        $subject = new XenforoService;

        $urls = array_column($subject->getAllUserGroups() ?? [], 'banner_image_url', 'id');

        $this->assertSame([
            1 => 'https://cdn.test/a.png',
            2 => 'https://xf.test/data/assets/b.png',
            3 => null,
            4 => null,
        ], $urls);
    }

    public function test_get_upgrade_group_ids_parses_extra_group_ids(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake([
            'https://xf.test/index.php?api/upgrade-stats' => Http::response([
                'userUpgrades' => [
                    ['user_upgrade_id' => 1, 'extra_group_ids' => '1507'],
                    ['user_upgrade_id' => 2, 'extra_group_ids' => '1507, 1600'],
                    ['user_upgrade_id' => 3, 'extra_group_ids' => [1601]],
                    ['user_upgrade_id' => 4, 'extra_group_ids' => ''],
                ],
            ], 200),
        ]);

        $subject = new XenforoService;

        $this->assertSame([1507, 1600, 1601], $subject->getUpgradeGroupIds());
    }

    public function test_get_user_secondary_group_ids_parses_comma_separated_string(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake([
            '*' => Http::response(['user' => ['secondary_group_ids' => ' 5, 20,,x,5']], 200),
        ]);

        $subject = new XenforoService;

        $this->assertSame([5, 20], $subject->getUserSecondaryGroupIds(77));
    }

    public function test_get_user_secondary_group_ids_returns_null_on_failure(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake(['*' => Http::response([], 500)]);

        $subject = new XenforoService;

        $this->assertNull($subject->getUserSecondaryGroupIds(77));
    }

    public function test_get_user_returns_zero_status_when_connection_fails(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake(['*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out')]);

        $subject = new XenforoService;

        $this->assertSame(['status' => 0, 'body' => null], $subject->get_user(77));
    }

    public function test_update_user_returns_zero_status_when_connection_fails(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake(['*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out')]);

        $subject = new XenforoService;

        $this->assertSame(['status' => 0, 'body' => null], $subject->update_user(77, ['custom_fields[trackerid]' => '1']));
    }

    public function test_get_upgrade_group_ids_returns_null_on_failure(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake(['*' => Http::response([], 500)]);

        $subject = new XenforoService;

        $this->assertNull($subject->getUpgradeGroupIds());
    }

    public function test_get_all_user_groups_returns_null_when_response_has_no_group_list(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake(['*' => Http::response(['userId' => 0], 200)]);

        $subject = new XenforoService;

        $this->assertNull($subject->getAllUserGroups());
    }

    public function test_get_all_user_groups_returns_null_on_failure(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-3',
        ]);

        Http::fake(['*' => Http::response([], 500)]);

        $subject = new XenforoService;

        $this->assertNull($subject->getAllUserGroups());
    }

    public function test_update_thread_updates_title_for_configured_thread(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-4',
            'plugins.xenforo.api_user' => '42',
        ]);

        Http::fake([
            'https://xf.test/api/threads/123' => Http::response(['ok' => true], 200),
        ]);

        $subject = new XenforoService;

        $result = $subject->update_thread(123, 'Updated Event Name');

        $this->assertSame(200, $result['status']);
        $this->assertSame(['ok' => true], $result['body']);

        Http::assertSent(function ($request)
        {
            return $request->url() === 'https://xf.test/api/threads/123'
                && $request->header('XF-Api-Key')[0] === 'key-4'
                && $request->header('XF-Api-User')[0] === '42'
                && ($request['title'] ?? null) === 'Updated Event Name';
        });
    }

    public function test_watch_thread_posts_to_trooper_api_endpoint_with_thread_id_and_email_subscribe(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-5',
        ]);

        Http::fake(['https://xf.test/api/trooper-api/watch-thread' => Http::response(['success' => true, 'watching' => true, 'email_subscribe' => true], 200)]);

        $subject = new XenforoService;
        $result = $subject->watch_thread(77, 888);

        $this->assertSame(200, $result['status']);

        Http::assertSent(function ($request)
        {
            return $request->url() === 'https://xf.test/api/trooper-api/watch-thread'
                && $request->method() === 'POST'
                && $request->header('XF-Api-Key')[0] === 'key-5'
                && $request->header('XF-Api-User')[0] === '888'
                && ($request['thread_id'] ?? null) == 77
                && ($request['email_subscribe'] ?? null) == true;
        });
    }

    public function test_watch_thread_returns_zero_status_when_not_configured(): void
    {
        config(['plugins.xenforo.base_url' => '', 'plugins.xenforo.api_key' => '']);

        Http::fake();

        $subject = new XenforoService;
        $result = $subject->watch_thread(77, 888);

        $this->assertSame(0, $result['status']);
        Http::assertNothingSent();
    }

    public function test_watch_thread_returns_zero_status_for_invalid_ids(): void
    {
        config(['plugins.xenforo.base_url' => 'https://xf.test', 'plugins.xenforo.api_key' => 'key']);

        Http::fake();

        $subject = new XenforoService;

        $this->assertSame(0, $subject->watch_thread(0, 888)['status']);
        $this->assertSame(0, $subject->watch_thread(77, 0)['status']);
        Http::assertNothingSent();
    }

    public function test_unwatch_thread_sends_delete_with_thread_id_to_trooper_api_endpoint(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-6',
        ]);

        Http::fake(['https://xf.test/api/trooper-api/watch-thread' => Http::response(['success' => true, 'watching' => false], 200)]);

        $subject = new XenforoService;
        $result = $subject->unwatch_thread(77, 888);

        $this->assertSame(200, $result['status']);

        Http::assertSent(function ($request)
        {
            return $request->url() === 'https://xf.test/api/trooper-api/watch-thread'
                && $request->method() === 'DELETE'
                && $request->header('XF-Api-Key')[0] === 'key-6'
                && $request->header('XF-Api-User')[0] === '888'
                && ($request['thread_id'] ?? null) == 77;
        });
    }

    public function test_unwatch_thread_returns_zero_status_when_not_configured(): void
    {
        config(['plugins.xenforo.base_url' => '', 'plugins.xenforo.api_key' => '']);

        Http::fake();

        $subject = new XenforoService;
        $result = $subject->unwatch_thread(77, 888);

        $this->assertSame(0, $result['status']);
        Http::assertNothingSent();
    }

    public function test_get_thread_posts_fetches_every_page_when_forum_page_size_is_smaller(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-5',
            'plugins.xenforo.api_user' => '42',
        ]);

        Cache::put('xenforo_smilies', [], 60);

        Http::fake([
            'https://xf.test/api/threads/46922/posts?page=1*' => Http::response([
                'posts' => $this->threadPosts(1, 20),
                'pagination' => ['current_page' => 1, 'last_page' => 2, 'per_page' => 20],
            ], 200),
            'https://xf.test/api/threads/46922/posts?page=2*' => Http::response([
                'posts' => $this->threadPosts(21, 6),
                'pagination' => ['current_page' => 2, 'last_page' => 2, 'per_page' => 20],
            ], 200),
        ]);

        $subject = new XenforoService;
        $result = $subject->get_thread_posts(46922, exclude_post_id: 1, per_page: 50, max_pages: 20);

        $this->assertCount(25, $result);
        $this->assertSame(26, $result[0]['post_id']);
        Http::assertSentCount(2);
    }

    public function test_get_thread_posts_stops_on_empty_page_without_pagination(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-6',
        ]);

        Cache::put('xenforo_smilies', [], 60);

        Http::fake([
            'https://xf.test/api/threads/9/posts?page=1*' => Http::response([
                'posts' => $this->threadPosts(1, 3),
            ], 200),
            'https://xf.test/api/threads/9/posts?page=2*' => Http::response(['posts' => []], 200),
        ]);

        $subject = new XenforoService;
        $result = $subject->get_thread_posts(9, max_pages: 5);

        $this->assertCount(3, $result);
        Http::assertSentCount(2);
    }

    public function test_get_thread_posts_renders_attachments_through_signed_tracker_urls(): void
    {
        // The attachment route belongs to the XenForo plugin.
        $this->enableXenforo();

        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-7',
        ]);

        Cache::put('xenforo_smilies', [], 60);

        Http::fake([
            'https://xf.test/api/threads/9/posts?page=1*' => Http::response([
                'posts' => [[
                    'post_id' => 5,
                    'message' => 'Cannot make it.[ATTACH type="full" size="619x721"]7398[/ATTACH]',
                    'post_date' => 1_700_000_000,
                    'User' => ['username' => 'trooper'],
                    'Attachments' => [[
                        'attachment_id' => 7398,
                        'filename' => 'photo.jpg',
                        'height' => 721,
                        'width' => 619,
                    ]],
                ]],
                'pagination' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
        ]);

        $subject = new XenforoService;
        $result = $subject->get_thread_posts(9);

        $this->assertSame('Cannot make it.', $result[0]['message']);
        $this->assertStringContainsString('alt="photo.jpg"', $result[0]['message_html']);
        $this->assertStringContainsString('/events/forum-attachments/7398?signature=', $result[0]['message_html']);
    }

    public function test_get_attachment_data_returns_file_contents(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-8',
        ]);

        Http::fake([
            'https://xf.test/api/attachments/7398/data' => Http::response('png-bytes', 200, [
                'Content-Type' => 'image/png',
                'Content-Disposition' => 'inline; filename="photo.png"',
            ]),
        ]);

        $subject = new XenforoService;

        $this->assertSame(
            ['content' => 'png-bytes', 'content_type' => 'image/png', 'filename' => 'photo.png'],
            $subject->get_attachment_data(7398)
        );
    }

    public function test_get_attachment_data_returns_null_on_failure(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-9',
        ]);

        Http::fake([
            'https://xf.test/api/attachments/1/data' => Http::response(null, 404),
        ]);

        $subject = new XenforoService;

        $this->assertNull($subject->get_attachment_data(1));
    }

    /**
     * @param  array<int, mixed>  $arguments
     */
    #[DataProvider('api_calls')]
    public function test_api_calls_send_nothing_when_the_forum_is_not_configured(
        string $method,
        array $arguments,
        mixed $expected,
    ): void {
        config(['plugins.xenforo.base_url' => '', 'plugins.xenforo.api_key' => '']);
        Http::fake();

        $this->assertSame($expected, (new XenforoService)->{$method}(...$arguments));
        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{0: string, 1: array<int, mixed>, 2: mixed}>
     */
    public static function api_calls(): array
    {
        $unsent = ['status' => 0, 'body' => null];

        return [
            'get_smilies' => ['get_smilies', [], []],
            'get_thread_posts' => ['get_thread_posts', [9], []],
            'get_attachment_data' => ['get_attachment_data', [1], null],
            'create_post' => ['create_post', [9, 'Hello'], $unsent],
            'move_thread' => ['move_thread', [9, 2], $unsent],
            'update_thread' => ['update_thread', [9, 'Title'], $unsent],
            'delete_thread' => ['delete_thread', [9], $unsent],
            'update_post' => ['update_post', [9, 'Hello'], $unsent],
            'get_user' => ['get_user', [9], $unsent],
            'update_user' => ['update_user', [9, []], $unsent],
            'get_upgrade_stats' => ['get_upgrade_stats', [], null],
            'get_user_upgrade_history' => ['get_user_upgrade_history', [9], null],
            'get_user_purchases' => ['get_user_purchases', [9], null],
            'get_user_groups' => ['get_user_groups', [9], null],
            'getAllUserGroups' => ['getAllUserGroups', [], null],
        ];
    }

    /**
     * @param  array<int, mixed>  $arguments
     */
    #[DataProvider('calls_with_a_missing_id')]
    public function test_api_calls_send_nothing_for_a_missing_id(string $method, array $arguments): void
    {
        $this->configureForum();
        Http::fake();

        (new XenforoService)->{$method}(...$arguments);

        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{0: string, 1: array<int, mixed>}>
     */
    public static function calls_with_a_missing_id(): array
    {
        return [
            'get_attachment_data' => ['get_attachment_data', [0]],
            'create_post' => ['create_post', [0, 'Hello']],
            'move_thread without a thread' => ['move_thread', [0, 2]],
            'move_thread without a forum' => ['move_thread', [9, 0]],
            'update_thread' => ['update_thread', [0, 'Title']],
            'delete_thread' => ['delete_thread', [0]],
            'update_post' => ['update_post', [0, 'Hello']],
            'get_user' => ['get_user', [0]],
            'update_user' => ['update_user', [0, []]],
            'get_user_upgrade_history' => ['get_user_upgrade_history', [0]],
            'get_user_groups' => ['get_user_groups', [0]],
        ];
    }

    public function test_clear_event_box_cache_asks_the_forum_to_clear_only_that_event(): void
    {
        $this->configureForum();
        Http::fake(['*' => Http::response(['success' => true], 200)]);

        $this->assertTrue((new XenforoService)->clear_event_box_cache(12298));

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://xf.test/api/trooper-api/event-cache'
            && $request->header('XF-Api-Key') === ['key']
            && $request->data() === ['event_id' => 12298]);
    }

    public function test_clear_event_box_cache_reports_a_failure_without_throwing(): void
    {
        $this->configureForum();
        Http::fake(['*' => Http::response([], 500)]);

        $this->assertFalse((new XenforoService)->clear_event_box_cache(12298));
    }

    /**
     * @param  array<int, mixed>  $arguments
     * @param  array<string, mixed>  $fields
     */
    #[DataProvider('writes')]
    public function test_writes_send_the_expected_request(
        string $method,
        array $arguments,
        string $http_method,
        string $path,
        string $acting_user,
        array $fields,
    ): void {
        $this->configureForum();
        Http::fake(['*' => Http::response(['success' => true], 200)]);

        $result = (new XenforoService)->{$method}(...$arguments);

        $this->assertSame(['status' => 200, 'body' => ['success' => true]], $result);
        Http::assertSent(fn (Request $request): bool => $request->method() === $http_method
            && $request->url() === 'https://xf.test'.$path
            && $request->header('XF-Api-Key') === ['key']
            && $request->header('XF-Api-User') === [$acting_user]
            && array_intersect_key($request->data(), $fields) == $fields);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function writes(): array
    {
        $bypass = ['api_bypass_permissions' => 1];

        return [
            'create_post' => ['create_post', [9, 'Hello', 555], 'POST', '/api/posts', '555', ['thread_id' => 9, 'message' => 'Hello'] + $bypass],
            'update_post' => ['update_post', [8, 'Edited', 555], 'POST', '/api/posts/8', '555', ['message' => 'Edited'] + $bypass],
            'update_post silently' => ['update_post', [8, 'Edited', 555, true], 'POST', '/api/posts/8', '555', ['message' => 'Edited', 'silent' => 1, 'clear_edit' => 1] + $bypass],
            'move_thread' => ['move_thread', [9, 332], 'POST', '/api/threads/9/move', '42', ['target_node_id' => 332] + $bypass],
            'delete_thread' => ['delete_thread', [9], 'DELETE', '/api/threads/9', '42', []],
            'update_user' => ['update_user', [77, ['secondary_group_ids' => [5, 6]]], 'POST', '/api/users/77', '42', ['secondary_group_ids' => [5, 6]] + $bypass],
        ];
    }

    #[DataProvider('post_writes')]
    public function test_posts_are_written_as_the_signed_in_trooper(string $method): void
    {
        $this->configureForum();
        $trooper = Trooper::factory()->create();
        OauthLogin::factory()->create([
            OauthLogin::TROOPER_ID => $trooper->id,
            OauthLogin::PROVIDER => 'xenforo',
            OauthLogin::PROVIDER_ID => '999',
        ]);
        Auth::login($trooper);
        Http::fake(['*' => Http::response([], 200)]);

        (new XenforoService)->{$method}(9, 'Hello');

        Http::assertSent(fn (Request $request): bool => $request->header('XF-Api-User') === ['999']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function post_writes(): array
    {
        return ['create_post' => ['create_post'], 'update_post' => ['update_post']];
    }

    public function test_get_smilies_makes_relative_images_absolute_and_caches_the_list(): void
    {
        $this->configureForum();
        Http::fake(['https://xf.test/api/smilies' => Http::response([
            'base_url' => 'https://cdn.test/',
            'smilies' => [
                ['smilie_id' => 1, 'image_url' => '/styles/a.png'],
                ['smilie_id' => 2, 'image_url' => 'https://other.test/b.png'],
            ],
        ])]);
        $subject = new XenforoService;

        $subject->get_smilies();
        $urls = array_column($subject->get_smilies(), 'image_url');

        $this->assertSame(['https://cdn.test/styles/a.png', 'https://other.test/b.png'], $urls);
        Http::assertSentCount(1);
    }

    /**
     * @param  array<string, mixed>|string  $body
     */
    #[DataProvider('unusable_smilie_responses')]
    public function test_get_smilies_returns_nothing_for_an_unusable_response(array|string $body, int $status): void
    {
        $this->configureForum();
        Http::fake(['*' => Http::response($body, $status)]);

        $this->assertSame([], (new XenforoService)->get_smilies());
    }

    /**
     * @return array<string, array{0: array<string, mixed>|string, 1: int}>
     */
    public static function unusable_smilie_responses(): array
    {
        return [
            'error' => [[], 500],
            'no list' => [['smilies' => 'none'], 200],
        ];
    }

    /**
     * @param  array<int, mixed>  $arguments
     */
    #[DataProvider('reads')]
    public function test_reads_are_empty_and_logged_when_the_forum_is_unreachable(
        string $method,
        array $arguments,
        mixed $expected,
    ): void {
        $this->configureForum();
        Http::fake(['*' => fn () => throw new ConnectionException('timed out')]);
        Log::shouldReceive('warning')->once();

        $this->assertSame($expected, (new XenforoService)->{$method}(...$arguments));
    }

    /**
     * @return array<string, array{0: string, 1: array<int, mixed>, 2: mixed}>
     */
    public static function reads(): array
    {
        return [
            'get_smilies' => ['get_smilies', [], []],
            'get_thread_posts' => ['get_thread_posts', [9], []],
            'get_attachment_data' => ['get_attachment_data', [1], null],
            'get_upgrade_stats' => ['get_upgrade_stats', [], null],
            'get_user_upgrade_history' => ['get_user_upgrade_history', [9], null],
            'get_user_groups' => ['get_user_groups', [9], null],
            'getAllUserGroups' => ['getAllUserGroups', [], null],
        ];
    }

    #[DataProvider('logged_reads')]
    public function test_an_error_response_is_logged(string $method): void
    {
        $this->configureForum();
        Http::fake(['*' => Http::response([], 500)]);
        Log::shouldReceive('warning')->once();

        $this->assertNull((new XenforoService)->{$method}(9));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function logged_reads(): array
    {
        return [
            'get_user_upgrade_history' => ['get_user_upgrade_history'],
            'get_user_groups' => ['get_user_groups'],
        ];
    }

    public function test_get_thread_posts_reads_the_other_field_names_and_orders_ties_by_id(): void
    {
        $this->configureForum();
        Cache::put('xenforo_smilies', [], 60);
        Http::fake(['*' => Http::response([
            'posts' => [
                ['post_id' => 1, 'message_text' => 'First', 'post_date' => 100, 'user' => [
                    'username' => 'one',
                    'avatar_urls' => ['s' => '/data/avatar.jpg'],
                    'custom_fields' => ['trackerid' => '31'],
                ]],
                ['post_id' => 2, 'message' => 'Second', 'post_date' => 100, 'username' => 'two', 'Attachments' => 'none'],
                ['message' => 'No id'],
            ],
            'pagination' => ['last_page' => 1],
        ])]);

        $result = (new XenforoService)->get_thread_posts(9);

        $this->assertSame([2, 1], array_column($result, 'post_id'));
        $this->assertSame(['two', 'one'], array_column($result, 'username'));
        $this->assertSame('https://xf.test/data/avatar.jpg', $result[1]['avatar_url']);
        $this->assertSame(31, $result[1]['tracker_id']);
        $this->assertSame('First', $result[1]['message']);
    }

    public function test_upgrade_history_lists_the_newest_first_with_the_amount_paid(): void
    {
        $this->configureForum();
        Http::fake(['https://xf.test/index.php?api/upgrade-stats/user&user_id=77' => Http::response([
            'donations' => [
                [
                    'user_upgrade_record_id' => 1,
                    'user_upgrade_id' => 3,
                    'start_date' => strtotime('2025-01-15 12:00:00 UTC'),
                    'end_date' => strtotime('2025-03-15 12:00:00 UTC'),
                    'status' => 'expired',
                    'cost_amount' => '5.00',
                ],
                [
                    'user_upgrade_record_id' => 2,
                    'title' => 'Donator',
                    'start_date' => strtotime('2025-06-15 12:00:00 UTC'),
                    'end_date' => strtotime('2025-06-20 12:00:00 UTC'),
                    'status' => 'active',
                    'cost_amount' => 10,
                ],
                'not a record',
            ],
        ])]);
        $subject = new XenforoService;

        $history = $subject->get_user_upgrade_history(77);

        $this->assertSame([2, 1], array_column($history, 'user_upgrade_record_id'));
        $this->assertSame(['Donator', 'Upgrade #3'], array_column($history, 'upgrade_title'));
        $this->assertSame([10.0, 15.0], array_column($history, 'total_amount'));
        $this->assertSame([2], array_column($subject->get_user_purchases(77), 'user_upgrade_record_id'));
    }

    public function test_get_all_user_groups_completes_protocol_relative_banners(): void
    {
        $this->configureForum();
        Http::fake(['*' => Http::response(['userGroups' => [
            $this->bannerGroup(1, 'A', '<img src="//cdn.test/a.png">'),
            $this->bannerGroup(2, 'B', '<img alt="no source">'),
        ]])]);

        $urls = array_column((new XenforoService)->getAllUserGroups(), 'banner_image_url', 'id');

        $this->assertSame([1 => 'https://cdn.test/a.png', 2 => null], $urls);
    }

    private function configureForum(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key',
            'plugins.xenforo.api_user' => '42',
        ]);
    }

    /**
     * @return array<int, array{post_id:int,message:string,post_date:int,User:array{username:string}}>
     */
    private function threadPosts(int $first_id, int $count): array
    {
        $posts = [];

        for ($post_id = $first_id; $post_id < $first_id + $count; $post_id++)
        {
            $posts[] = [
                'post_id' => $post_id,
                'message' => 'Post '.$post_id,
                'post_date' => 1_700_000_000 + $post_id,
                'User' => ['username' => 'trooper'.$post_id],
            ];
        }

        return $posts;
    }

    /**
     * @return array{groupID:int,title:string,bannerText:string}
     */
    private function bannerGroup(int $id, string $title, string $banner_html): array
    {
        return ['groupID' => $id, 'title' => $title, 'bannerText' => $banner_html];
    }
}
