<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('tt_trooper_assistant_usage');
        Schema::dropIfExists('tt_assistant_feedback');

        // One row per trooper per day: what Ask cost, never what was asked.
        Schema::create('tt_trooper_assistant_usage', function (Blueprint $table): void
        {
            $table->id();
            $table->foreignId('trooper_id')->constrained('tt_troopers')->cascadeOnDelete();
            $table->date('usage_date');
            $table->unsignedInteger('questions')->default(0);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cache_read_tokens')->default(0);
            $table->unsignedInteger('cache_write_tokens')->default(0);
            $table->decimal('cost', 10, 6)->default(0);
            $table->timestamps();

            $table->unique(['trooper_id', 'usage_date']);
            $table->index('usage_date');
        });

        // Thumbs up or down on one answer. Kept apart from who asked: no trooper id.
        Schema::create('tt_assistant_feedback', function (Blueprint $table): void
        {
            $table->id();
            $table->boolean('is_helpful');
            $table->string('question', 500);
            $table->text('answer');
            $table->string('model', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tt_assistant_feedback');
        Schema::dropIfExists('tt_trooper_assistant_usage');
    }
};
