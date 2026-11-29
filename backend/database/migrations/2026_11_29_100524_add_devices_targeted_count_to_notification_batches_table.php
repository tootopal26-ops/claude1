<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Surfaces the one number the admin notifications pages never showed: how many device
 * tokens a batch actually had to push to, as distinct from how many players were targeted.
 * Set synchronously inside NotificationService::notify() (it already loops every
 * recipient's devicePushTokens() to dispatch a job per token), so it is correct the instant
 * the batch is created — it does not wait on the queue, unlike push_sent_count/
 * push_failed_count. A batch with recipient_count > 0 and devices_targeted_count = 0 means
 * none of those players have ever registered a working device for push — the single most
 * common reason "I sent a notification and nothing arrived" happens, and previously nothing
 * in the admin UI could tell staff that was the cause.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_batches', function (Blueprint $table) {
            $table->unsignedInteger('devices_targeted_count')->default(0)->after('recipient_count');
        });
    }

    public function down(): void
    {
        Schema::table('notification_batches', function (Blueprint $table) {
            $table->dropColumn('devices_targeted_count');
        });
    }
};
