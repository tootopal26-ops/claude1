<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daily, weekly and monthly leaderboards each get their own carousel, so a
 * "leaderboard" placement banner now also carries which period it belongs to.
 * Home banners have no period (the column stays null for them). Existing
 * leaderboard banners default to "daily" so they keep showing somewhere
 * rather than disappearing from every period at once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leaderboard_banners', function (Blueprint $table) {
            $table->string('period', 10)->nullable()->after('placement');
        });

        DB::table('leaderboard_banners')->where('placement', 'leaderboard')->update(['period' => 'daily']);

        Schema::table('leaderboard_banners', function (Blueprint $table) {
            $table->index(['placement', 'period', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::table('leaderboard_banners', function (Blueprint $table) {
            $table->dropIndex(['placement', 'period', 'display_order']);
            $table->dropColumn('period');
        });
    }
};
