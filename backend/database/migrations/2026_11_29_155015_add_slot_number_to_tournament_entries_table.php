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
        Schema::table('tournament_entries', function (Blueprint $table) {
            // Nullable so existing confirmed entries (booked before this feature) are left
            // alone; every new booking is required to pick one by ConfirmSlotBookingAction's
            // validation. Multiple NULLs are allowed under the unique index, so that never
            // conflicts with real picks.
            $table->unsignedSmallInteger('slot_number')->nullable()->after('user_id');
            $table->unique(['tournament_id', 'slot_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tournament_entries', function (Blueprint $table) {
            $table->dropUnique(['tournament_id', 'slot_number']);
            $table->dropColumn('slot_number');
        });
    }
};
