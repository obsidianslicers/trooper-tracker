<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each trooper's recap of a year: its numbers, worked out once and kept, so a past year plays
 * the same every time, and when the trooper was told it was ready.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('tt_trooper_wrapped');

        Schema::create('tt_trooper_wrapped', function (Blueprint $table)
        {
            $table->id();
            $table->foreignId('trooper_id')->constrained('tt_troopers')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->json('stats');
            $table->dateTime('generated_at');
            $table->dateTime('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['trooper_id', 'year']);
            $table->index(['year', 'notified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tt_trooper_wrapped');
    }
};
