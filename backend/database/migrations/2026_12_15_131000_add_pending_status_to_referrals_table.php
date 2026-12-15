<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Referral rewards are now locked until the referred player's first deposit (see
 * ReferralService::applyReferral/releaseIfPending), so a row can exist before either
 * reward has been credited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referrals', function (Blueprint $table) {
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('referrals', function (Blueprint $table) {
            $table->enum('status', ['completed', 'failed'])->default('completed')->change();
        });
    }
};
