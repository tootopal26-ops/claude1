<?php

namespace App\Livewire\Admin;

use App\Domain\Tournament\UpdateTournamentCredentialAction;
use App\Models\AuditLog;
use App\Models\Tournament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The flat "every tournament" list, shared by Admin and Manager. Includes the spec's Copy
 * tournament feature: a fresh duplicate with a new ID and the same applicable configuration,
 * but a new date/time chosen by the staff member and none of the original's Room ID/Password,
 * participants, results or payment records — Tournament::create() only ever reads its own
 * #[Fillable] columns, so none of those ever gets copied even by accident.
 *
 * Also carries the "authorized Admin/Manager exceptional correction" path the spec reserves
 * for Room ID/Password once a Worker's own 5-minute correction window has passed — gated on
 * the same tournaments.manage permission as Create/Copy, which a Worker never holds (see
 * RolePermissions), and reusing UpdateTournamentCredentialAction's own audit trail
 * (TournamentCredentialRevision + 'tournament.credentials_updated') rather than a separate one.
 */
#[Layout('components.layouts.admin')]
class TournamentList extends Component
{
    use WithPagination;

    public ?Tournament $copyingTournament = null;

    public string $copyScheduledAt = '';

    public ?Tournament $editingCredentialsTournament = null;

    public string $editRoomId = '';

    public string $editRoomPassword = '';

    public ?string $credentialError = null;

    public function openCopy(int $tournamentId): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('tournaments.manage'), 403);

        $tournament = Tournament::findOrFail($tournamentId);
        $this->copyingTournament = $tournament;
        $this->copyScheduledAt = $tournament->scheduled_start_at->copy()->addDay()->format('Y-m-d\TH:i');
        $this->resetErrorBag('copyScheduledAt');
    }

    public function cancelCopy(): void
    {
        $this->copyingTournament = null;
        $this->resetErrorBag('copyScheduledAt');
    }

    public function confirmCopy(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('tournaments.manage'), 403);

        if ($this->copyingTournament === null) {
            return;
        }

        $validated = $this->validate(['copyScheduledAt' => ['required', 'date', 'after:now']], [], ['copyScheduledAt' => 'date and time']);

        $source = $this->copyingTournament;

        $copy = Tournament::create([
            'game_id' => $source->game_id,
            'title' => $source->title,
            'description' => $source->description,
            'rules' => $source->rules,
            'image_path' => $source->image_path,
            'mode' => $source->mode,
            'entry_fee' => $source->entry_fee,
            'required_ad_tickets' => $source->required_ad_tickets,
            'per_kill_reward' => $source->per_kill_reward,
            'prize_pool' => $source->prize_pool,
            'total_slots' => $source->total_slots,
            'min_players' => $source->min_players,
            'scheduled_start_at' => $validated['copyScheduledAt'],
            'status' => 'upcoming',
        ]);

        AuditLog::record('tournament.copied', Auth::guard('staff')->user(), $copy, [
            'source_tournament_id' => $source->id,
            'title' => $copy->title,
        ]);

        $this->copyingTournament = null;
        session()->flash('status', "\"{$source->title}\" copied to a new tournament on {$copy->scheduled_start_at->format('d M, H:i')}.");
    }

    public function openEditCredentials(int $tournamentId): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('tournaments.manage'), 403);

        $this->credentialError = null;
        $this->editRoomId = '';
        $this->editRoomPassword = '';
        $this->editingCredentialsTournament = Tournament::with('credential')->findOrFail($tournamentId);
    }

    public function cancelEditCredentials(): void
    {
        $this->editingCredentialsTournament = null;
        $this->credentialError = null;
    }

    public function confirmEditCredentials(UpdateTournamentCredentialAction $action): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('tournaments.manage'), 403);

        if ($this->editingCredentialsTournament === null) {
            return;
        }

        $this->credentialError = null;
        $tournament = $this->editingCredentialsTournament;

        try {
            $action->execute($tournament, $this->editRoomId ?: null, $this->editRoomPassword ?: null, Auth::guard('staff')->user());
        } catch (ValidationException $exception) {
            $this->credentialError = collect($exception->errors())->flatten()->first();

            return;
        }

        $this->editingCredentialsTournament = null;
        session()->flash('status', "Room credentials corrected for \"{$tournament->title}\".");
    }

    /**
     * "Where safe" per the spec: upcoming, and no one has joined at all yet (any entry status,
     * not only confirmed ones — a pending or cancelled entry row still means something has
     * already happened that a delete would silently wipe out via its cascading foreign key).
     * Any tournament that already has a joined player is cancelled instead, through the
     * existing auto-cancel/refund system — deleting it here would skip that refund entirely.
     */
    public function deleteTournament(int $tournamentId): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('tournaments.manage'), 403);

        $tournament = Tournament::findOrFail($tournamentId);

        abort_unless(
            $tournament->status === 'upcoming' && ! $tournament->entries()->exists(),
            403,
            'Only an upcoming tournament with no joined players can be deleted.',
        );

        AuditLog::record('tournament.deleted', Auth::guard('staff')->user(), $tournament, ['title' => $tournament->title]);

        $tournament->delete();

        session()->flash('status', "Tournament \"{$tournament->title}\" deleted.");
    }

    public function render()
    {
        $tournaments = Tournament::with(['game', 'credential'])
            ->withCount([
                'entries as joined_count' => fn ($query) => $query->where('status', 'confirmed'),
                'entries as entries_count',
            ])
            ->whereNull('history_hidden_at')
            ->orderByDesc('scheduled_start_at')
            ->paginate(15);

        return view('livewire.admin.tournament-list', compact('tournaments'));
    }
}
