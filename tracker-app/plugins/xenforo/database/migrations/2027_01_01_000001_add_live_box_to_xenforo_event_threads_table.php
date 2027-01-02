<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * has_live_box: the thread was posted with the forum's live event box, so its post is the short
 * fallback and the box shows everything else. Threads posted before keep their full text.
 * post_hash: the SHA-256 of the text last written to the thread's first post, so the post is
 * only edited when its text really changes.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('tt_xenforo_event_threads', function (Blueprint $table)
        {
            $table->boolean('has_live_box')->default(false)->after('post_id');
            $table->char('post_hash', 64)->nullable()->after('has_live_box');
        });
    }

    public function down(): void
    {
        Schema::table('tt_xenforo_event_threads', function (Blueprint $table)
        {
            $table->dropColumn(['has_live_box', 'post_hash']);
        });
    }
};
