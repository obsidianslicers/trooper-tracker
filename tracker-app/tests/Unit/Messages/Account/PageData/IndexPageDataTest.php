<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Account\PageData;

use App\Enums\AdministrativeNotifications;
use App\Enums\TroopCorrectionStatus;
use App\Enums\TrooperNotifications;
use App\Messages\Account\PageData\IndexPageData;
use App\Models\EventTrooper;
use App\Models\TroopCorrection;
use App\Models\Trooper;
use App\Plugins\PluginNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexPageDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_gives_administrators_every_administrative_notification(): void
    {
        $trooper = Trooper::factory()->asSystemOwner()->create();
        $subject = new IndexPageData($trooper);

        $values = $this->administrativeValues($this->payload($subject));

        $this->assertEqualsCanonicalizing(
            array_column(AdministrativeNotifications::cases(), 'value'),
            $values
        );
    }

    public function test_handle_gives_moderators_administrative_notifications_without_admin_only(): void
    {
        $trooper = Trooper::factory()->asModerator()->create();
        $subject = new IndexPageData($trooper);

        $values = $this->administrativeValues($this->payload($subject));

        $this->assertContains(AdministrativeNotifications::TROOPER_MILESTONES->value, $values);
        $this->assertContains(AdministrativeNotifications::TROOPER_REQUESTS->value, $values);
        $this->assertContains(AdministrativeNotifications::TROOPER_REGISTRATIONS->value, $values);
        $this->assertNotContains(AdministrativeNotifications::TROOPERS_MERGED->value, $values);
    }

    public function test_handle_gives_members_no_administrative_notifications(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $subject = new IndexPageData($trooper);

        $this->assertSame([], $this->administrativeValues($this->payload($subject)));
    }

    public function test_handle_fills_sparse_notification_preferences_with_defaults(): void
    {
        $key = TrooperNotifications::cases()[0]->value;
        $trooper = Trooper::factory()->asMember()->create([
            'notification_preferences' => [$key => ['mail' => false]],
        ]);
        $subject = new IndexPageData($trooper);

        $preferences = $this->payload($subject)['notifications']['notification_preferences'];

        $this->assertEquals(['mail' => false, 'fcm' => true, 'database' => true], $preferences[$key]);
    }

    public function test_handle_sends_preferences_only_for_the_categories_offered(): void
    {
        $member = $this->payload(new IndexPageData(Trooper::factory()->asMember()->create()));
        $administrator = $this->payload(new IndexPageData(Trooper::factory()->asSystemOwner()->create()));

        $this->assertEqualsCanonicalizing(
            array_column(TrooperNotifications::cases(), 'value'),
            array_keys($member['notifications']['notification_preferences'])
        );
        $this->assertCount(
            count(AdministrativeNotifications::cases()) + count(TrooperNotifications::cases()),
            $administrator['notifications']['notification_preferences']
        );
    }

    public function test_handle_sends_no_trooper_id_or_email(): void
    {
        $payload = $this->payload(new IndexPageData(Trooper::factory()->asMember()->create()));

        $this->assertArrayNotHasKey('trooper_id', $payload);
        $this->assertArrayNotHasKey('email', $payload);
    }

    public function test_handle_includes_plugin_notification_categories(): void
    {
        $plugins = $this->app->make(PluginNotifications::class);
        $plugins->add('forum_reply', 'Forum Reply');
        $plugins->add('forum_flag', 'Forum Flag', for_command_staff: true);
        $plugins->add('forum_audit', 'Forum Audit', administrator_only: true);

        $moderator = $this->payload(new IndexPageData(Trooper::factory()->asModerator()->create()));
        $administrator = $this->payload(new IndexPageData(Trooper::factory()->asSystemOwner()->create()));

        $trooper_values = array_column($moderator['notifications']['trooper_notification_enums'], 'value');
        $this->assertContains('forum_reply', $trooper_values);
        $this->assertNotContains('forum_flag', $trooper_values);
        $this->assertContains('forum_flag', $this->administrativeValues($moderator));
        $this->assertNotContains('forum_audit', $this->administrativeValues($moderator));
        $this->assertContains('forum_audit', $this->administrativeValues($administrator));
        $this->assertEquals(
            ['mail' => true, 'fcm' => true, 'database' => true],
            $moderator['notifications']['notification_preferences']['forum_reply'],
        );
    }

    public function test_handle_lists_the_troopers_own_credit_requests_newest_first(): void
    {
        $trooper = Trooper::factory()->asMember()->create();
        $older = TroopCorrection::factory()
            ->forEventTrooper(EventTrooper::factory()->forTrooper($trooper)->create())
            ->create([TroopCorrection::CREATED_AT => now()->subDays(3)]);
        $denied = TroopCorrection::factory()
            ->forEventTrooper(EventTrooper::factory()->forTrooper($trooper)->create())
            ->create([TroopCorrection::STATUS => TroopCorrectionStatus::DENIED, TroopCorrection::DECIDED_AT => now()]);
        TroopCorrection::factory()->forEventTrooper(EventTrooper::factory()->create())->create();

        $payload = $this->payload(new IndexPageData($trooper));

        $this->assertSame([$denied->id, $older->id], array_column($payload['credit_requests'], 'id'));
        $this->assertSame('denied', $payload['credit_requests'][0]['status']);
        $this->assertNotNull($payload['credit_requests'][0]['decided_on']);
        $this->assertNull($payload['credit_requests'][1]['decided_on']);
        $this->assertSame(route('events.troop-correction', $denied), $payload['credit_requests'][0]['url']);
    }

    public function test_handle_sends_an_empty_list_before_any_credit_request(): void
    {
        $payload = $this->payload(new IndexPageData(Trooper::factory()->asMember()->create()));

        $this->assertSame([], $payload['credit_requests']);
    }

    /**
     * The payload as the page receives it, Resources resolved.
     *
     * @return array<string, mixed>
     */
    private function payload(IndexPageData $subject): array
    {
        return json_decode(json_encode($subject->handle()), true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function administrativeValues(array $data): array
    {
        return array_column($data['notifications']['administrative_notification_enums'], 'value');
    }
}
