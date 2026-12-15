<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-curated profile pictures a player can choose instead of uploading their own:
 * free "default" ones (price_coins = 0) and coin-priced ones they unlock once and keep
 * (see profile_image_unlocks). The picture itself is never replaced in place once
 * created — editing only changes the price/visibility/order — because the same asset
 * can end up shared across many players' avatar_asset_id (see ProfileImageService),
 * and swapping it under them would break every avatar already pointing at it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('image_asset_id')->constrained('storage_assets')->restrictOnDelete();
            $table->unsignedInteger('price_coins')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_images');
    }
};
