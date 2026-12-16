<?php

namespace App\Livewire\Admin;

use App\Domain\Storage\StorageService;
use App\Domain\Tournament\SubmitTournamentResultsAction;
use App\Models\StaffUser;
use App\Models\StorageAsset;
use App\Models\Tournament;
use App\Support\RolePermissions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Result entry — shared by generic results.submit staff and the Result Maker role, which is
 * additionally restricted to its own assigned tournaments (see assertCanAct()). Kills,
 * position and prize are each independently optional; the kill reward
 * (kills × per_kill_reward) is always added on top of the entered prize for the amount that
 * actually counts against the prize pool and gets credited — see finalPrize().
 */
#[Layout('components.layouts.admin')]
class TournamentResults extends Component
{
    use WithFileUploads;

    public Tournament $tournament;

    /**
     * @var array<int, array{tournament_entry_id: int, username: string, rank: string, kills: string, prize_awarded: string}>
     */
    public array $rows = [];

    public string $search = '';

    public string $notice = '';

    public ?string $submitError = null;

    public $evidenceFile = null;

    public ?string $evidenceError = null;

    public function mount(Tournament $tournament): void
    {
        $this->tournament = $tournament;
        $this->assertCanAct();

        $entries = $tournament->entries()->where('status', 'confirmed')->with(['user', 'results'])->orderBy('created_at')->get();

        $this->rows = $entries->values()->map(function ($entry) {
            $current = $entry->currentResult();

            return [
                'tournament_entry_id' => $entry->id,
                'username' => $entry->user->username,
                'rank' => $current?->rank !== null ? (string) $current->rank : '',
                'kills' => $current ? (string) $current->kills : '',
                'prize_awarded' => $current ? (string) $current->prize_awarded : '',
            ];
        })->all();

        $this->notice = (string) ($tournament->result_notice ?? '');
    }

    /**
     * A plain results.submit staff member may score any tournament (unchanged); a Result
     * Maker-role account may only score a tournament belonging to one of its assigned games.
     */
    private function assertCanAct(): void
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();

        abort_unless($staff->hasPermission('results.submit'), 403);

        if ($staff->role === RolePermissions::RESULT_MAKER) {
            abort_unless($staff->isAssignedToGame($this->tournament->game_id), 403, 'This tournament is not assigned to you.');
        }
    }

    /**
     * The amount that actually counts against the prize pool and gets credited: the entered
     * prize plus the automatic kill reward — never credited separately, never twice.
     */
    private function finalPrize(array $row): string
    {
        $kills = $row['kills'] !== '' ? (int) $row['kills'] : 0;
        $prize = $row['prize_awarded'] !== '' ? (string) $row['prize_awarded'] : '0.00';

        return bcadd($prize, bcmul((string) $kills, (string) $this->tournament->per_kill_reward, 2), 2);
    }

    #[Computed]
    public function remainingPool(): string
    {
        $distributed = collect($this->rows)->reduce(fn ($carry, $row) => bcadd($carry, $this->finalPrize($row), 2), '0.00');

        return bcsub((string) $this->tournament->prize_pool, $distributed, 2);
    }

    #[Computed]
    public function filteredRowIndexes(): array
    {
        if ($this->search === '') {
            return array_keys($this->rows);
        }

        $needle = mb_strtolower($this->search);

        return collect($this->rows)
            ->filter(fn ($row) => str_contains(mb_strtolower($row['username']), $needle))
            ->keys()
            ->all();
    }

    /**
     * @return Collection<int, StorageAsset>
     */
    #[Computed]
    public function evidence()
    {
        return StorageAsset::query()
            ->where('bucket', 'tournament_evidence')
            ->where('subject_type', $this->tournament->getMorphClass())
            ->where('subject_id', $this->tournament->id)
            ->orderByDesc('created_at')
            ->get();
    }

    public function uploadEvidence(StorageService $storage): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('results.upload_attachments'), 403);

        $this->evidenceError = null;

        $this->validate(['evidenceFile' => ['required', 'file']]);

        try {
            $storage->store($this->evidenceFile, 'tournament_evidence', $this->tournament, Auth::guard('staff')->user());
        } catch (ValidationException $exception) {
            $this->evidenceError = collect($exception->errors())->flatten()->first();

            return;
        }

        $this->evidenceFile = null;
        unset($this->evidence);
    }

    public function deleteEvidence(int $assetId, StorageService $storage): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('results.upload_attachments'), 403);

        $asset = StorageAsset::query()
            ->where('bucket', 'tournament_evidence')
            ->where('subject_type', $this->tournament->getMorphClass())
            ->where('subject_id', $this->tournament->id)
            ->findOrFail($assetId);

        $storage->delete($asset, Auth::guard('staff')->user());

        unset($this->evidence);
    }

    public function submit(SubmitTournamentResultsAction $action): void
    {
        $this->assertCanAct();

        $this->submitError = null;

        $this->validate([
            'rows.*.rank' => ['nullable', 'integer', 'min:1'],
            'rows.*.kills' => ['nullable', 'integer', 'min:0'],
            'rows.*.prize_awarded' => ['nullable', 'numeric', 'min:0'],
            'notice' => ['nullable', 'string', 'max:2000'],
        ]);

        $results = collect($this->rows)->map(fn ($row) => [
            'tournament_entry_id' => $row['tournament_entry_id'],
            'rank' => $row['rank'] !== '' ? (int) $row['rank'] : null,
            'kills' => $row['kills'] !== '' ? (int) $row['kills'] : 0,
            'prize_awarded' => (string) $this->finalPrize($row),
        ])->all();

        try {
            $revisionNumber = $action->execute($this->tournament, $results, Auth::guard('staff')->user(), $this->notice);
        } catch (ValidationException $exception) {
            $this->submitError = collect($exception->errors())->flatten()->first();

            return;
        }

        $this->tournament->refresh();
        session()->flash('status', $revisionNumber === 1 ? 'Results published.' : 'Results revised.');
    }

    public function render()
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();

        // Only a Result Maker is ever locked out of its own just-submitted result — every
        // other actor may still revise (the spec's "authorized Admin intervention" path).
        $editLocked = $staff->role === RolePermissions::RESULT_MAKER && $this->tournament->completed_at !== null;

        return view('livewire.admin.tournament-results', [
            'editLocked' => $editLocked,
        ]);
    }
}
