<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Tests;

use PHPUnit\Framework\TestCase;
use TroopTracker\Plugins\GalacticHolidays\Support\AwayMissions;

class WordListTest extends TestCase
{
    /**
     * A replacement holding a listed word would be swapped again on every change to the page.
     */
    public function test_no_replacement_contains_a_listed_word(): void
    {
        foreach (glob(dirname(__DIR__).'/lang/*/words.php') as $file)
        {
            $words = require $file;
            $pattern = '/\b('.implode('|', array_map('preg_quote', array_keys($words))).')\b/iu';

            foreach ($words as $from => $to)
            {
                $this->assertDoesNotMatchRegularExpression($pattern, $to, "{$file}: {$from}");
            }
        }
    }

    public function test_every_mission_line_is_in_the_english_file(): void
    {
        $lines = require dirname(__DIR__).'/lang/en/missions.php';

        foreach ((new AwayMissions)->all() as $mission)
        {
            foreach (['name', 'place', 'briefing', 'punchline'] as $field)
            {
                $this->assertArrayHasKey($mission[$field], $lines);
            }
        }
    }
}
