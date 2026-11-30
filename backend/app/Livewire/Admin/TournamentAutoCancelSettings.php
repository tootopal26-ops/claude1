<?php

namespace App\Livewire\Admin;

use App\Domain\Settings\PlatformSettingsService;
use App\Livewire\Admin\Ads\Concerns\EditsSettings;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin > Automatic Tournament Cancellation: the global on/off switch, the credentials
 * grace period and the history retention window (see
 * AutoCancelMissingCredentialsCommand / CleanupTournamentHistoryCommand), plus a report
 * of every tournament either auto-cancel rule has cancelled — reasons, refund totals, and
 * anything stuck or failing. This report intentionally reads tournaments regardless of
 * history_hidden_at: it is an audit view, not the day-to-day tournament list, so a
 * cancellation stays visible here long after it has dropped out of history elsewhere.
 */
#[Layout('components.layouts.admin')]
class TournamentAutoCancelSettings extends Component
{
    use EditsSettings;
    use WithPagination;

    protected function settingKeys(): array
    {
        return [
            'tournament_auto_cancel_enabled', 'tournament_credentials_grace_minutes', 'tournament_history_retention_hours',
        ];
    }

    protected function actor(): StaffUser
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();

        return $staff;
    }

    protected function ensureCanManage(): void
    {
        abort_unless($this->actor()->hasPermission('tournaments.cancel'), 403);
    }

    public function mount(PlatformSettingsService $settings): void
    {
        $this->ensureCanManage();
        $this->loadSettings($settings);
    }

    public function save(PlatformSettingsService $settings): void
    {
        $this->saveSettings($settings, 'Automatic cancellation settings saved.');
    }

    public function render()
    {
        $this->ensureCanManage();

        $autoCancelled = Tournament::query()
            ->with('game')
            ->withCount(['entries as refunded_count' => fn ($query) => $query->where('status', 'refunded')])
            ->withSum(['entries as refunded_amount' => fn ($query) => $query->where('status', 'refunded')], 'entry_fee_paid')
            ->where('auto_cancelled', true)
            ->orderByDesc('completed_at')
            ->paginate(15);

        $totals = Tournament::query()
            ->where('auto_cancelled', true)
            ->selectRaw('count(*) as tournaments')
            ->first();

        $refundTotals = TournamentEntry::query()
            ->whereIn('tournament_id', Tournament::query()->where('auto_cancelled', true)->select('id'))
            ->where('status', 'refunded')
            ->selectRaw('count(*) as players, coalesce(sum(entry_fee_paid), 0) as amount')
            ->first();

        $graceMinutes = (int) config('minimax.tournament_credentials_grace_minutes');

        // Past the credentials deadline, auto-cancel is on, but still upcoming/ongoing —
        // either the scheduler hasn't run in the last minute or something keeps throwing
        // for it (see "Failing" below, which would also explain why it is still here).
        $pending = config('minimax.tournament_auto_cancel_enabled')
            ? Tournament::query()
                ->with('game')
                ->whereIn('status', ['upcoming', 'ongoing'])
                ->whereNull('credentials_released_at')
                ->where('scheduled_start_at', '<=', now()->subMinutes($graceMinutes))
                ->orderBy('scheduled_start_at')
                ->limit(20)
                ->get()
            : collect();

        $failing = Tournament::query()
            ->with('game')
            ->whereNotNull('auto_cancel_failed_at')
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->orderByDesc('auto_cancel_failed_at')
            ->limit(20)
            ->get();

        return view('livewire.admin.tournament-auto-cancel-settings', [
            'autoCancelled' => $autoCancelled,
            'totalTournaments' => (int) ($totals->tournaments ?? 0),
            'totalRefundedPlayers' => (int) ($refundTotals->players ?? 0),
            'totalRefundedAmount' => (string) ($refundTotals->amount ?? '0.00'),
            'pending' => $pending,
            'failing' => $failing,
            'history' => $this->settingsHistory(),
        ]);
    }
}
