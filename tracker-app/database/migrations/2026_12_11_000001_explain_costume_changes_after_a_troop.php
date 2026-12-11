<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The FAQ answer on changing a sign-up said "Yes" with no limit. After sign-ups close, a
 * trooper can still fix their costume for 30 days after the event ends, Made It or not; after
 * that, command staff change it on the Roster tab.
 *
 * Only an answer still as FaqSeeder wrote it is changed: one Command Staff edited keeps their
 * text.
 */
return new class extends Migration {
    private const SECTION = 'Signing Up for Events';

    private const TITLE = 'Can I update my signup after the fact?';

    /** md5 of the answer FaqSeeder and the 2026-11-25 FAQ update wrote. */
    private const WAS = '560b6c46260f10486dd656ec66c5b34d';

    public const DESCRIPTION = <<<'MD'
Yes. Once you're signed up, your row on the shift's roster is your sign-up. Press **Edit** on it to change your costume, backup costume, or switch between **Going** and **Tentative**, then press **Done**. Each change saves as soon as you pick it.

After sign-ups close, you can still fix the costume you wore for **30 days after the event ends**, even after you've answered **Made It**. After that, ask command staff to change it.
MD;

    public function up(): void
    {
        $section_id = DB::table('tt_faq_sections')
            ->where('label', self::SECTION)
            ->whereNull('deleted_at')
            ->value('id');

        if ($section_id === null)
        {
            return;
        }

        $row = DB::table('tt_faq')
            ->where('section_id', $section_id)
            ->where('title', self::TITLE)
            ->whereNull('deleted_at')
            ->first();

        if ($row === null || md5(trim(str_replace("\r\n", "\n", (string) $row->description))) !== self::WAS)
        {
            return;
        }

        DB::table('tt_faq')->where('id', $row->id)->update([
            'description' => self::DESCRIPTION,
            'updated_at' => now(),
        ]);
    }

    /**
     * The old answer left out a limit that is real; there is no reason to put it back.
     */
    public function down(): void
    {
    }
};
