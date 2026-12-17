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
        Schema::table('notification_batches', function (Blueprint $table) {
            // One optional image shown with the push, shared by every recipient of this
            // batch (never re-uploaded per notification row). See StorageService's
            // 'notification_images' bucket.
            $table->foreignId('image_asset_id')->nullable()->after('data')->constrained('storage_assets')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notification_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('image_asset_id');
        });
    }
};
