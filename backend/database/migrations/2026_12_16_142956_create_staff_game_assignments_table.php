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
        // Which Worker or Result Maker may act on which game — the sole source of truth for
        // "assigned games" in both dashboards, replacing the per-tournament
        // staff_tournament_assignments table. A Worker gets exactly one row (enforced in
        // RoleForm, not here); a Result Maker may have several.
        Schema::create('staff_game_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_user_id')->constrained('staff_users')->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by_staff_id')->nullable()->constrained('staff_users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['staff_user_id', 'game_id']);
            $table->index('game_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_game_assignments');
    }
};
