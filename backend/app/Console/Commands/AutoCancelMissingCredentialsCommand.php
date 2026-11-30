<?php

namespace App\Console\Commands;

use App\Domain\Notifications\NotificationService;
use App\Domain\Wallet\WalletService;
use App\Models\AuditLog;
use App\Models\Tournament;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Auto-cancels a tournament whose Room ID and Room Password still haven't
 * both been published this many minutes after scheduled_start_at (the
 * "cancellation grace period", Admin-editable — see
 * PlatformSettingsService / tournament_credentials_grace_minutes), and
 * refunds every confirmed entry's paid fee exactly once via
 * WalletService's idempotent refundExact. Applies to every game and every
 * tournament mode alike — nothing here is game- or mode-specific.
 *
 * Room ID and Room Password are always released together, atomically, by
 * ReleaseCredentialsAction — so "only one of the two is published" can't
 * occur in this system; checking credentials_released_at alone correctly
 * covers "neither published" and "only one published" at once. Releasing
 * credentials also immediately moves status to 'ongoing', which this
 * command still matches on, so a tournament whose join window closed
 * before anyone released credentials is still caught.
 *
 * A tournament whose credentials_released_at is already set is never
 * touched here, regardless of status — that's staff deciding to run the
 * match, which overrides this rule entirely (edge case: "already started
 * with valid credentials").
 *
 * Can be turned off globally from the Admin panel
 * (tournament_auto_cancel_enabled) without touching min-players
 * auto-cancellation, which is a separate, unrelated rule.
 */
#[Signature('tournaments:auto-cancel-missing-credentials')]
#[Description('Cancel and refund tournaments whose room credentials were not published within the grace period')]
class AutoCancelMissingCredentialsCommand extends Command
{
    public const string REASON_PREFIX = 'Room credentials not published within';

    public function __construct(
        private readonly WalletService $wallet,
        private readonly NotificationService $notifications,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (! config('minimax.tournament_auto_cancel_enabled')) {
            $this->line('Automatic tournament cancellation is turned off — nothing to do.');

            return self::SUCCESS;
        }

        $graceMinutes = (int) config('minimax.tournament_credentials_grace_minutes');
        $cutoff = now()->subMinutes($graceMinutes);

        $candidateIds = Tournament::query()
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->whereNull('credentials_released_at')
            ->where('scheduled_start_at', '<=', $cutoff)
            ->pluck('id');

        $cancelled = 0;
        $failed = 0;

        foreach ($candidateIds as $tournamentId) {
            try {
                if ($this->cancelIfStillMissingCredentials($tournamentId, $graceMinutes)) {
                    $cancelled++;
                }
            } catch (Throwable $exception) {
                $failed++;
                $this->recordFailure($tournamentId, $exception);
            }
        }

        $this->line("Auto-cancelled {$cancelled} tournament(s) missing room credentials.".($failed > 0 ? " {$failed} failed and will retry on the next run." : ''));

        return self::SUCCESS;
    }

    private function cancelIfStillMissingCredentials(int $tournamentId, int $graceMinutes): bool
    {
        $refundableEntries = DB::transaction(function () use ($tournamentId, $graceMinutes) {
            /** @var Tournament|null $tournament */
            $tournament = Tournament::query()->lockForUpdate()->find($tournamentId);

            if ($tournament === null
                || ! in_array($tournament->status, ['upcoming', 'ongoing'], true)
                || $tournament->credentials_released_at !== null) {
                return null;
            }

            if (now()->lessThan($tournament->credentialsDeadline())) {
                return null;
            }

            $confirmedEntries = $tournament->entries()->where('status', 'confirmed')->with('user')->get();

            $tournament->status = 'cancelled';
            $tournament->cancellation_reason = self::REASON_PREFIX." {$graceMinutes} minutes";
            $tournament->completed_at = now();
            $tournament->auto_cancelled = true;
            $tournament->auto_cancel_failed_at = null;
            $tournament->auto_cancel_last_error = null;
            $tournament->save();

            AuditLog::record('tournament.auto_cancelled', null, $tournament, [
                'reason' => 'credentials_not_released',
                'grace_minutes' => $graceMinutes,
                'confirmed_count' => $confirmedEntries->count(),
            ]);

            foreach ($confirmedEntries as $entry) {
                $hasFee = (float) $entry->entry_fee_paid > 0;

                if ($hasFee) {
                    $this->wallet->refundExact(
                        $entry->user,
                        "tournament.entry_fee:{$entry->id}",
                        "tournament.refund:{$entry->id}",
                        $entry,
                        'Tournament cancelled — room credentials not published in time.',
                    );
                }

                $entry->status = $hasFee ? 'refunded' : 'cancelled';
                $entry->save();
            }

            return $confirmedEntries;
        });

        if ($refundableEntries === null) {
            return false;
        }

        if ($refundableEntries->isNotEmpty()) {
            $tournament = Tournament::find($tournamentId);

            $this->notifications->notify(
                recipients: $refundableEntries->pluck('user'),
                type: 'tournament.cancelled',
                title: 'Tournament cancelled',
                body: "{$tournament->title} was cancelled because the room ID and password weren't published in time. Any entry fee you paid has been refunded.",
                data: ['tournament_id' => (string) $tournamentId],
                idempotencyKey: "tournament.cancelled:{$tournamentId}",
            );
        }

        return true;
    }

    /**
     * Leaves a visible, queryable breadcrumb (Admin's "Failed or pending refunds" view
     * reads auto_cancel_failed_at) in addition to the log entry — a transaction that threw
     * was rolled back in full, so the tournament is untouched and will be retried on the
     * very next run; this only records that an attempt failed and why.
     */
    private function recordFailure(int $tournamentId, Throwable $exception): void
    {
        Log::error('Auto-cancel (missing credentials) failed for a tournament', [
            'tournament_id' => $tournamentId,
            'exception' => $exception->getMessage(),
        ]);

        Tournament::query()->whereKey($tournamentId)->update([
            'auto_cancel_failed_at' => now(),
            'auto_cancel_last_error' => mb_substr($exception->getMessage(), 0, 500),
        ]);
    }
}
