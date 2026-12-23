<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where each postal code is, imported from GeoNames for the garrison's country, so a trooper's
 * home postal code becomes a Near me starting point without calling Google. Troopers store only
 * the code, never a street address.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('tt_postal_codes', function (Blueprint $table)
        {
            $table->id();
            $table->char('country_code', 2);
            $table->string('postal_code', length: 16);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();

            $table->unique(['country_code', 'postal_code']);
        });

        Schema::table('tt_troopers', function (Blueprint $table)
        {
            $table->string('home_postal_code', length: 16)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('tt_troopers', function (Blueprint $table)
        {
            $table->dropColumn('home_postal_code');
        });

        Schema::dropIfExists('tt_postal_codes');
    }
};
