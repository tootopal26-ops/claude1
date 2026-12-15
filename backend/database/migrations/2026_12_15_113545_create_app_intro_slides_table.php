<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The onboarding carousel shown to a player before they sign in or register,
 * the very first time the app is opened. Admin-managed so the slides can be
 * changed without an app release.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_intro_slides', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80);
            $table->string('subtitle', 160)->nullable();
            $table->foreignId('image_asset_id')->nullable()->constrained('storage_assets')->nullOnDelete();
            $table->foreignId('thumbnail_asset_id')->nullable()->constrained('storage_assets')->nullOnDelete();
            $table->unsignedTinyInteger('focal_x')->default(50);
            $table->unsignedTinyInteger('focal_y')->default(50);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_intro_slides');
    }
};
