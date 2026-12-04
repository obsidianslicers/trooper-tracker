<?php

declare(strict_types=1);

namespace Database\Seeders\FloridaGarrison\Support;

/**
 * Garrison-specific facts the TT1.0 import needs: the region legacy squad 0 maps to, the
 * legacy squad ids, and the placeholder trooper. Defaults to Florida so the existing
 * FloridaGarrisonSeeder is unchanged.
 */
final class LegacyGarrison
{
    private static ?array $profile = null;

    /**
     * @param  array{name: string, placeholder_id?: int|null, command_staff_ids?: list<int>|null, clubs_accepting_flag_alone?: list<string>, handlers_are_members?: bool, visitor_squad?: int, place_remaining_members_in_club?: bool, squads: array<string, array<string, mixed>>}  $profile
     */
    public static function use(array $profile): void
    {
        self::$profile = $profile;
    }

    /**
     * Back to the Florida default.
     */
    public static function reset(): void
    {
        self::$profile = null;
    }

    public static function name(): string
    {
        return self::profile()['name'];
    }

    /**
     * The TT1.0 trooper that stood in for guests (cred.php `placeholder`), whose sign-ups
     * carry the guest's name in the note. Null when the garrison had none.
     */
    public static function placeholderId(): ?int
    {
        return self::profile()['placeholder_id'] ?? null;
    }

    /**
     * Whether a TT1.0 moderator (permissions 2) imports as a moderator. TT1.0 had no other
     * way to let someone create events, so a garrison can list its actual command staff
     * (legacy trooper ids) in `command_staff_ids`; its other moderators import as event
     * coordinators. Without a list every moderator stays a moderator.
     */
    public static function isCommandStaff(int $legacy_trooper_id): bool
    {
        $command_staff_ids = self::profile()['command_staff_ids'] ?? null;

        return $command_staff_ids === null || in_array($legacy_trooper_id, $command_staff_ids, true);
    }

    /**
     * Whether a club's TT1.0 permission flag (`p501`, `pMando`...) proves membership when the
     * trooper has no club id on file (`clubs_accepting_flag_alone`). Without a list a
     * membership needs an id.
     */
    public static function acceptsFlagAlone(string $permission_column): bool
    {
        return in_array($permission_column, self::profile()['clubs_accepting_flag_alone'] ?? [], true);
    }

    /**
     * Whether a TT1.0 handler flag (4) can make a trooper a member of that club or its squads
     * (`handlers_are_members`). Without the setting it can.
     */
    public static function handlersAreMembers(): bool
    {
        return self::profile()['handlers_are_members'] ?? true;
    }

    /**
     * The TT1.0 squad value marking 501st members from other garrisons (`visitor_squad`), who
     * import as visitors. Null when the garrison doesn't use one.
     */
    public static function visitorSquad(): ?int
    {
        return self::profile()['visitor_squad'] ?? null;
    }

    /**
     * Whether a member with no squad or region membership in a club becomes a member of the club
     * itself (`place_remaining_members_in_club`). Membership lists, service records and rosters
     * only see a trooper with an is_member assignment.
     */
    public static function placesRemainingMembersInClub(): bool
    {
        return self::profile()['place_remaining_members_in_club'] ?? false;
    }

    /**
     * Legacy squad metadata keyed by organization name.
     *
     * @return array<string, array{legacy_id: int, logo: string, eventForum: int, userGroup: int}>
     */
    public static function squads(): array
    {
        return self::profile()['squads'];
    }

    private static function profile(): array
    {
        return self::$profile ?? self::florida();
    }

    private static function florida(): array
    {
        return [
            'name' => 'Florida Garrison',
            //  see Issues\Fix208
            'placeholder_id' => 1206,
            'squads' => [
                'Everglades Squad' => [
                    'legacy_id' => 1,
                    'logo' => 'everglades_emblem.png',
                    'eventForum' => 9,
                    'userGroup' => 44,
                ],
                'Makaze Squad' => [
                    'legacy_id' => 2,
                    'logo' => 'makaze_emblem.png',
                    'eventForum' => 8,
                    'userGroup' => 45,
                ],
                'Parjai Squad' => [
                    'legacy_id' => 3,
                    'logo' => 'parjai_emblem.png',
                    'eventForum' => 186,
                    'userGroup' => 250,
                ],
                'Squad 7' => [
                    'legacy_id' => 4,
                    'logo' => 'squad7_emblem.png',
                    'eventForum' => 7,
                    'userGroup' => 683,
                ],
                'Tampa Bay Squad' => [
                    'legacy_id' => 5,
                    'logo' => 'tampabay_emblem.png',
                    'eventForum' => 73,
                    'userGroup' => 43,
                ],
            ],
        ];
    }
}
