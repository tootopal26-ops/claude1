<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Admin/Staff panels no longer offer a Day/Night toggle or a choice of
     * color theme/font — every portal now renders one fixed MINI MAX palette,
     * so the saved per-portal mode preference has nothing left to drive.
     */
    public function up(): void
    {
        Schema::table('staff_users', function (Blueprint $table) {
            $table->dropColumn('theme_modes');
        });
    }

    public function down(): void
    {
        Schema::table('staff_users', function (Blueprint $table) {
            $table->json('theme_modes')->nullable()->after('is_active');
        });
    }
};
