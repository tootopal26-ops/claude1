<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tournament_results', function (Blueprint $table) {
            // Position is now an independently optional input (see Result Maker's result
            // entry) — a player with no recorded position is a null rank, not a fabricated
            // one, and the player-facing results list already sorts nulls last.
            $table->unsignedInteger('rank')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tournament_results', function (Blueprint $table) {
            $table->unsignedInteger('rank')->nullable(false)->change();
        });
    }
};
