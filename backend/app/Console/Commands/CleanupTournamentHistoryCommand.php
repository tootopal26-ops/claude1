<?php

namespace App\Console\Commands;

use App\Models\Tournament;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Hides a completed or cancelled tournament from the Completed history (app and Admin
 * panel's general tournament list) once tournament_history_retention_hours have passed
 * since it first entered that status (Tournament::completed_at) — for every game and
 * every tournament mode alike.
 *
 * This only ever sets history_hidden_at; it never deletes a Tournament row or anything
 * that references one. Entries, results, wallet ledger entries and audit logs are all
 * kept exactly as they are, per the existing retention policy — a hidden tournament's
 * financial and audit trail stays fully intact, just no longer surfaced in the rolling
 * history list. The Admin panel's dedicated auto-cancellation report reads past
 * history_hidden_at on purpose, so cancelled tournaments stay visible there permanently.
 */
#[Signature('tournaments:cleanup-history')]
#[Description('Hide completed/cancelled tournaments from history once the retention window has passed')]
class CleanupTournamentHistoryCommand extends Command
{
    public function handle(): int
    {
        $retentionHours = (int) config('minimax.tournament_history_retention_hours');
        $cutoff = now()->subHours($retentionHours);

        $hidden = Tournament::query()
            ->whereIn('status', ['completed', 'cancelled'])
            ->whereNull('history_hidden_at')
            ->whereNotNull('completed_at')
            ->where('completed_at', '<=', $cutoff)
            ->update(['history_hidden_at' => now()]);

        $this->line("Hid {$hidden} tournament(s) from history past the {$retentionHours}h retention window.");

        return self::SUCCESS;
    }
}
