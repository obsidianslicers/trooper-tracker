<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A trooper's own forum choices. No row means the defaults.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('tt_trooper_xenforo_settings', function (Blueprint $table)
        {
            $table->id();
            $table->foreignId('trooper_id')
                ->unique()
                ->constrained('tt_troopers')
                ->cascadeOnDelete();
            $table->boolean('is_card_hidden')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tt_trooper_xenforo_settings');
    }
};
