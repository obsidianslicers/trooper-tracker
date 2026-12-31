<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\GalacticHolidays\Tests;

use PHPUnit\Framework\TestCase;
use TroopTracker\Plugins\GalacticHolidays\Enums\Holiday;

class SettingsPageTest extends TestCase
{
    public function test_every_setting_is_in_its_holiday_s_section(): void
    {
        $manifest = json_decode((string) file_get_contents(dirname(__DIR__).'/plugin.json'), true);
        $groups = array_column($manifest['settings'], 'group', 'key');

        foreach (Holiday::cases() as $holiday)
        {
            $group = $groups[$holiday->switchSetting()];

            $this->assertNotEmpty($group, $holiday->value);
            $this->assertSame($group, $groups[$holiday->previewSetting()], $holiday->value);

            if ($holiday->dateSetting() !== null)
            {
                $this->assertSame($group, $groups[$holiday->dateSetting()], $holiday->value);
            }
        }

        $this->assertSame($groups['april_fools'], $groups['april_fools_words']);
        $this->assertSame($groups['april_fools'], $groups['april_fools_missions']);
    }
}
