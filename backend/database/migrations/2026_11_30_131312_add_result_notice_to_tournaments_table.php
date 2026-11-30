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
        Schema::table('tournaments', function (Blueprint $table) {
            // Set with the result, shown to players in the Completed tab below the results
            // table. Optional — a blank notice is stored as null and the section is never
            // shown at all, never as an empty block. completed_at (already on this table)
            // doubles as "when results were first published", the origin of the 30-minute
            // result-edit window — no separate column needed for that.
            $table->text('result_notice')->nullable()->after('cancellation_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropColumn('result_notice');
        });
    }
};
