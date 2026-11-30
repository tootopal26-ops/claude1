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
        // Which Worker or Result Maker may act on which tournament — the sole source of
        // truth for "assigned tournaments" in both dashboards. "Assigned games" (as shown
        // to admin when creating a Worker) is never stored separately: it is only a filter
        // over this same table, computed from the distinct games among a staff member's
        // assigned tournaments, since the user's own example makes clear the real unit of
        // assignment is the tournament, not the game.
        Schema::create('staff_tournament_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_user_id')->constrained('staff_users')->cascadeOnDelete();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by_staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['staff_user_id', 'tournament_id']);
            $table->index('tournament_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_tournament_assignments');
    }
};
