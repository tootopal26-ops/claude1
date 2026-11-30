<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            // When the tournament first reached completed/cancelled — the 24h history
            // retention clock starts here, not at updated_at (which keeps changing for
            // unrelated reasons such as a corrected result).
            $table->dateTime('completed_at')->nullable()->after('cancellation_reason');
            // Set by the history-cleanup job once completed_at is more than the configured
            // retention window in the past. Hides the tournament from history views without
            // ever deleting it or anything that references it (entries, results, wallet
            // ledger, audit logs all stay exactly as they are).
            $table->dateTime('history_hidden_at')->nullable()->after('completed_at');
            // True for both auto-cancel paths (underfilled, missing credentials) so the
            // Admin panel can list "automatically cancelled tournaments" precisely, distinct
            // from any future manual cancellation.
            $table->boolean('auto_cancelled')->default(false)->after('history_hidden_at');
            // Set when an auto-cancel run throws while processing this tournament (for
            // example a missing wallet debit to refund against), so Admin can see exactly
            // which tournament is stuck and why instead of it silently retrying forever.
            $table->dateTime('auto_cancel_failed_at')->nullable()->after('auto_cancelled');
            $table->string('auto_cancel_last_error', 500)->nullable()->after('auto_cancel_failed_at');

            $table->index(['status', 'completed_at']);
        });

        // Backfill existing completed/cancelled tournaments so the history-cleanup job has
        // a starting point for them too, rather than never retiring them. updated_at is the
        // best available proxy for "when this last changed" on rows that predate this column.
        DB::table('tournaments')
            ->whereIn('status', ['completed', 'cancelled'])
            ->whereNull('completed_at')
            ->update(['completed_at' => DB::raw('updated_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropIndex(['status', 'completed_at']);
            $table->dropColumn(['completed_at', 'history_hidden_at', 'auto_cancelled', 'auto_cancel_failed_at', 'auto_cancel_last_error']);
        });
    }
};
