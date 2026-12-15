<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The entitlement a player buys for one coin-priced profile image: unique per
 * (player, image), so a second purchase cannot exist even if the application check
 * were bypassed, and it points at the ledger row that paid for it. Same shape as
 * section_unlocks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_image_unlocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('profile_image_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('price_paid');
            $table->foreignId('wallet_ledger_entry_id')->nullable()->constrained('wallet_ledger_entries')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'profile_image_id']);
            $table->index('profile_image_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_image_unlocks');
    }
};
