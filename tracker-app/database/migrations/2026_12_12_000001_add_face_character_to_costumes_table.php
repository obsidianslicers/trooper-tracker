<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The face character a costume portrays (Darth Vader, Din Djarin), shared by its variants, so the
 * event page can warn when someone else is already that character on the shift. Null when the
 * costume isn't a face character.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('tt_costumes', function (Blueprint $table)
        {
            $table->string('face_character', length: 128)->nullable()->after('name');
            $table->index('face_character');
        });
    }

    public function down(): void
    {
        Schema::table('tt_costumes', function (Blueprint $table)
        {
            $table->dropIndex(['face_character']);
            $table->dropColumn('face_character');
        });
    }
};
