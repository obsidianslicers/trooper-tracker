<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Enums\AchievementType;
use App\Enums\TrooperTheme;
use App\Models\Trooper;
use App\Models\TrooperAchievement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The title on a service record follows the trooper's leaderboard rank in powers of two,
 * with a ladder of names per theme.
 *
 * @see Trooper::getTitleByTrooperRank()
 */
class TrooperRankTitleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The highest rank that still earns each title, then one past the last.
     */
    private const RANKS = [1, 3, 7, 15, 31, 63, 127, 255, 511, 1023, 2047, 2048];

    /**
     * @param  list<string>  $titles  The title for each entry in RANKS.
     */
    #[DataProvider('ladders')]
    public function test_each_rank_band_has_its_title(TrooperTheme $theme, array $titles): void
    {
        foreach (self::RANKS as $index => $rank)
        {
            $subject = $this->rankedTrooper($theme, $rank);

            $this->assertSame($titles[$index], $subject->getTitleByTrooperRank(), "{$theme->value} rank {$rank}");
        }
    }

    #[DataProvider('newcomerTitles')]
    public function test_a_trooper_with_fewer_than_two_shifts_gets_the_starting_title(
        TrooperTheme $theme,
        string $title,
    ): void {
        $subject = Trooper::factory()->create([Trooper::THEME => $theme]);
        $this->achievement($subject, AchievementType::TROOPER_SHIFTS, 1);
        $this->achievement($subject, AchievementType::TROOPER_RANK, 1);

        $this->assertSame($title, $subject->getTitleByTrooperRank());
    }

    public function test_rank_two_shares_the_second_title(): void
    {
        $subject = $this->rankedTrooper(TrooperTheme::SITH, 2);

        $this->assertSame('Sith Lord', $subject->getTitleByTrooperRank());
    }

    /**
     * The title match has no fallback, so a new theme must get its own ladder.
     */
    public function test_every_theme_has_titles(): void
    {
        foreach (TrooperTheme::cases() as $theme)
        {
            $newcomer = Trooper::factory()->create([Trooper::THEME => $theme]);
            $ranked = $this->rankedTrooper($theme, 1);

            $this->assertNotSame('', $newcomer->getTitleByTrooperRank(), "{$theme->value} newcomer");
            $this->assertNotSame('', $ranked->getTitleByTrooperRank(), "{$theme->value} rank 1");
        }
    }

    public static function ladders(): array
    {
        return [
            'clone' => [TrooperTheme::CLONE, [
                'Supreme Commander', 'Marshal Commander', 'Senior Commander', 'Regimental Commander',
                'Battalion Commander', 'Captain', 'Lieutenant', 'Sergeant Major', 'Sergeant',
                'Corporal', 'Trooper', 'Cadet',
            ]],
            'bounty hunter' => [TrooperTheme::BOUNTY_HUNTER, [
                'Guild Master', 'Apex Predator', 'Legendary Hunter', 'Elite Enforcer',
                'Veteran Tracker', 'Guild Contractor', 'Huntsman', 'Tracker', 'Specialist',
                'Hireling', 'Fledgling', 'Foundling',
            ]],
            'rebel' => [TrooperTheme::REBEL, [
                'Supreme Commander', 'General', 'Commander', 'Captain', 'Major', 'Lieutenant',
                'Vanguard', 'Sergeant', 'Corporal', 'Private', 'Recruit', 'Outcast',
            ]],
            'sith' => [TrooperTheme::SITH, [
                'Sith Emperor', 'Sith Lord', 'Sith Master', 'Inquisitor', 'Marauder', 'Assassin',
                'Overseer', 'Apprentice', 'Acolyte', 'Neophyte', 'Adept', 'Initiate',
            ]],
            'stormtrooper' => [TrooperTheme::STORMTROOPER, [
                'Grand Moff', 'Moff', 'General', 'Colonel', 'Major', 'Captain', 'Lieutenant',
                'Sergeant Major', 'Sergeant', 'Corporal', 'Trooper', 'Recruit',
            ]],
        ];
    }

    public static function newcomerTitles(): array
    {
        return [
            'clone' => [TrooperTheme::CLONE, 'Cadet'],
            'bounty hunter' => [TrooperTheme::BOUNTY_HUNTER, 'Foundling'],
            'rebel' => [TrooperTheme::REBEL, 'Outcast'],
            'sith' => [TrooperTheme::SITH, 'Initiate'],
            'stormtrooper' => [TrooperTheme::STORMTROOPER, 'Recruit'],
        ];
    }

    private function rankedTrooper(TrooperTheme $theme, int $rank): Trooper
    {
        $trooper = Trooper::factory()->create([Trooper::THEME => $theme]);
        $this->achievement($trooper, AchievementType::TROOPER_SHIFTS, 10);
        $this->achievement($trooper, AchievementType::TROOPER_RANK, $rank);

        return $trooper;
    }

    private function achievement(Trooper $trooper, AchievementType $type, int $value): void
    {
        TrooperAchievement::factory()
            ->state([
                TrooperAchievement::TROOPER_ID => $trooper->id,
                TrooperAchievement::TYPE => $type,
                TrooperAchievement::VALUE => $value,
            ])
            ->create();
    }
}
