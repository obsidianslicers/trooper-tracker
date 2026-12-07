<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Laravel\Socialite\Two\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class XenforoProviderTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();

        // Extends a plugin class, so it can only load once the plugin is loaded.
        require_once __DIR__.'/TestableXenforoProvider.php';
    }

    public function test_get_auth_url_builds_authorize_url_with_state_and_scope(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.authorize_path' => '/index.php?oauth/authorize',
            'plugins.xenforo.token_path' => '/index.php?oauth/token',
            'plugins.xenforo.me_path' => '/api/me',
        ]);

        $subject = new TestableXenforoProvider(
            Request::create('/'),
            'client-id',
            'client-secret',
            'https://app.test/callback'
        );

        $url = $subject->publicGetAuthUrl('abc123');

        $this->assertStringContainsString('https://xf.test/index.php?oauth/authorize', $url);
        $this->assertStringContainsString('state=abc123', $url);
        $this->assertStringContainsString('scope=user%3Aread', $url);
        $this->assertStringNotContainsString('user%3Awrite', $url);
    }

    public function test_get_token_url_uses_configured_token_path(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.token_path' => '/oauth/token',
        ]);

        $subject = new TestableXenforoProvider(
            Request::create('/'),
            'id',
            'secret',
            'https://app.test/callback'
        );

        $this->assertSame('https://xf.test/oauth/token', $subject->publicGetTokenUrl());
    }

    public function test_map_user_to_object_prefers_original_avatar_then_large_then_medium(): void
    {
        $subject = new TestableXenforoProvider(
            Request::create('/'),
            'id',
            'secret',
            'https://app.test/callback'
        );

        $user = $subject->publicMapUserToObject([
            'me' => [
                'user_id' => 25,
                'username' => 'TK-421',
                'email' => 'tk421@example.test',
                'avatar_urls' => [
                    'o' => 'https://img/original.jpg',
                    'l' => 'https://img/large.jpg',
                    'm' => 'https://img/medium.jpg',
                ],
            ],
        ]);

        $this->assertInstanceOf(User::class, $user);
        $this->assertSame(25, $user->id);
        $this->assertSame('TK-421', $user->nickname);
        $this->assertSame('https://img/original.jpg', $user->avatar);
    }

    public function test_get_token_fields_includes_authorization_code_grant_type(): void
    {
        $subject = new TestableXenforoProvider(
            Request::create('/'),
            'id',
            'secret',
            'https://app.test/callback'
        );

        $fields = $subject->publicGetTokenFields('code-1');

        $this->assertSame('authorization_code', $fields['grant_type']);
        $this->assertSame('code-1', $fields['code']);
    }

    public function test_user_from_token_reads_the_forum_user_with_the_token(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.me_path' => '/api/me',
        ]);

        $forum = new MockHandler([new Response(200, [], json_encode(['me' => ['user_id' => 25, 'username' => 'TK-421']]))]);
        $subject = new TestableXenforoProvider(Request::create('/'), 'id', 'secret', 'https://app.test/callback');
        $subject->setHttpClient(new Client(['handler' => HandlerStack::create($forum)]));

        $user = $subject->userFromToken('token-1');

        $this->assertSame(25, $user->id);
        $this->assertSame('https://xf.test/api/me', (string) $forum->getLastRequest()->getUri());
        $this->assertSame('Bearer token-1', $forum->getLastRequest()->getHeaderLine('Authorization'));
    }

    /**
     * @param  array<string, string>  $avatar_urls
     */
    #[DataProvider('smaller_avatars')]
    public function test_map_user_to_object_falls_back_to_smaller_avatars(array $avatar_urls, ?string $expected): void
    {
        $subject = new TestableXenforoProvider(Request::create('/'), 'id', 'secret', 'https://app.test/callback');

        $this->assertSame($expected, $subject->publicMapUserToObject(['avatar_urls' => $avatar_urls])->avatar);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string|null}>
     */
    public static function smaller_avatars(): array
    {
        return [
            'large' => [['l' => 'https://img/large.jpg', 'm' => 'https://img/medium.jpg'], 'https://img/large.jpg'],
            'medium' => [['m' => 'https://img/medium.jpg'], 'https://img/medium.jpg'],
            'none' => [[], null],
        ];
    }
}
