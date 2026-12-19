<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Light/Dark UI preference, chosen from Settings. Null means the
     * default, Light. One preference per staff account (not per portal):
     * every portal authenticates through the same `staff` guard against
     * this table, so it naturally applies wherever that account signs in.
     */
    public function up(): void
    {
        Schema::table('staff_users', function (Blueprint $table) {
            $table->string('theme')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('staff_users', function (Blueprint $table) {
            $table->dropColumn('theme');
        });
    }
};
