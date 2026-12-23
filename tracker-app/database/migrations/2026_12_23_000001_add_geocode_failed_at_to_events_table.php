<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the tracker last gave up placing the event's map pin from its venue address (not found,
 * outside the garrison's area, or past the daily limit), so the event page can ask for the pin
 * to be placed by hand. Null once the event has a pin.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('tt_events', function (Blueprint $table)
        {
            $table->timestamp('geocode_failed_at')->nullable()->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('tt_events', function (Blueprint $table)
        {
            $table->dropColumn('geocode_failed_at');
        });
    }
};
