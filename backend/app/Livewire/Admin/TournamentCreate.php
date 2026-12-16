<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Game;
use App\Models\Tournament;
use App\Support\Portal;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class TournamentCreate extends Component
{
    public ?Tournament $tournament = null;

    public ?int $game_id = null;

    public string $title = '';

    public string $description = '';

    public string $mode = 'solo';

    /** Free (rewarded-ad tickets, no fee) or Paid (the existing wallet entry fee, no tickets). */
    public string $entry_mode = 'free';

    public float $entry_fee = 0;

    public int $required_ad_tickets = 0;

    public float $per_kill_reward = 0;

    public float $prize_pool = 0;

    public int $total_slots = 48;

    public ?int $min_players = null;

    public string $scheduled_start_at = '';

    public function mount(?Tournament $tournament = null): void
    {
        if ($tournament === null) {
            $this->scheduled_start_at = now()->addDay()->format('Y-m-d\TH:i');
            $this->required_ad_tickets = (int) config('minimax.tickets_default_free');

            return;
        }

        abort_unless($tournament->status === 'upcoming', 403, 'Only an upcoming tournament can be edited.');

        $this->tournament = $tournament;
        $this->game_id = $tournament->game_id;
        $this->title = $tournament->title;
        $this->description = (string) $tournament->description;
        $this->mode = $tournament->mode;
        $this->entry_mode = (float) $tournament->entry_fee > 0 ? 'paid' : 'free';
        $this->entry_fee = (float) $tournament->entry_fee;
        $this->required_ad_tickets = $tournament->required_ad_tickets;
        $this->per_kill_reward = (float) $tournament->per_kill_reward;
        $this->prize_pool = (float) $tournament->prize_pool;
        $this->total_slots = $tournament->total_slots;
        $this->min_players = $tournament->min_players;
        $this->scheduled_start_at = $tournament->scheduled_start_at->format('Y-m-d\TH:i');
    }

    /**
     * Whether a player has already joined under this tournament's current financial terms —
     * while true, entry_mode/entry_fee/required_ad_tickets/prize_pool are locked, since
     * changing what a joined player paid for (or stands to win) after the fact isn't safe.
     */
    public function hasJoinedEntries(): bool
    {
        return $this->tournament !== null && $this->tournament->entries()->exists();
    }

    /**
     * Friendly names for validation messages ("The game field is required").
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'game_id' => 'game',
            'total_slots' => 'total slots',
            'min_players' => 'minimum teams',
            'entry_fee' => 'entry fee',
            'entry_mode' => 'entry mode',
            'required_ad_tickets' => 'tickets',
            'per_kill_reward' => 'per-kill reward',
            'prize_pool' => 'prize pool',
            'scheduled_start_at' => 'start time',
        ];
    }

    public function save(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('tournaments.manage'), 403);

        $validated = $this->validate([
            'game_id' => ['required', 'exists:games,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'mode' => ['required', 'in:solo,duo,squad'],
            'entry_mode' => ['required', 'in:free,paid'],
            // A paid tournament must cost something; a free one costs nothing (it may need tickets instead).
            'entry_fee' => $this->entry_mode === 'paid' ? ['required', 'numeric', 'min:0.01'] : ['required', 'numeric', 'in:0'],
            'required_ad_tickets' => $this->entry_mode === 'free'
                ? ['required', 'integer', 'min:0', 'max:'.(int) config('minimax.tickets_max_per_tournament')]
                : ['required', 'integer', 'in:0'],
            'per_kill_reward' => ['required', 'numeric', 'min:0'],
            'prize_pool' => ['required', 'numeric', 'min:0'],
            'total_slots' => ['required', 'integer', 'min:1', 'max:200'],
            'min_players' => ['nullable', 'integer', 'min:1', 'lte:total_slots'],
            'scheduled_start_at' => ['required', 'date', 'after:now'],
        ]);

        unset($validated['entry_mode']);

        if ($this->tournament !== null) {
            $this->updateExisting($validated);

            return;
        }

        $tournament = Tournament::create([
            ...$validated,
            'status' => 'upcoming',
        ]);

        AuditLog::record('tournament.created', Auth::guard('staff')->user(), $tournament, [
            'title' => $tournament->title,
            'entry_fee' => (string) $tournament->entry_fee,
            'required_ad_tickets' => $tournament->required_ad_tickets,
        ]);

        session()->flash('status', "Tournament \"{$tournament->title}\" created.");

        $this->redirectRoute(Portal::routeName('tournaments.index'), navigate: false);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function updateExisting(array $validated): void
    {
        abort_unless($this->tournament->status === 'upcoming', 403, 'Only an upcoming tournament can be edited.');

        // A joined player relied on the entry fee/ticket requirement they paid under and the
        // prize pool they're playing for — those three never change once anyone has joined,
        // however the rest of the listing (title, image, schedule, slots, per-kill reward...)
        // safely can.
        if ($this->hasJoinedEntries()) {
            unset($validated['entry_fee'], $validated['required_ad_tickets'], $validated['prize_pool']);
        }

        $this->tournament->update($validated);

        AuditLog::record('tournament.edited', Auth::guard('staff')->user(), $this->tournament, [
            // getChanges() is Eloquent's own cast-aware dirty detection — far more reliable
            // than comparing raw request values against raw attributes ourselves (a Carbon
            // cast and a datetime-local string, for instance, are never trivially equal).
            'changed' => array_keys($this->tournament->getChanges()),
        ]);

        session()->flash('status', "Tournament \"{$this->tournament->title}\" updated.");

        $this->redirectRoute(Portal::routeName('tournaments.index'), navigate: false);
    }

    /** Switching to Paid drops the tickets; switching to Free drops the fee and restores the default tickets. */
    public function updatedEntryMode(string $mode): void
    {
        if ($mode === 'paid') {
            $this->required_ad_tickets = 0;
        } else {
            $this->entry_fee = 0;
            $this->required_ad_tickets = (int) config('minimax.tickets_default_free');
        }
    }

    public function render()
    {
        $games = Game::where('is_active', true)->orderBy('display_order')->get();

        // Editing an existing tournament whose game was since deactivated must still show
        // that game selected, rather than silently leaving the dropdown empty.
        if ($this->tournament !== null && ! $games->contains('id', $this->game_id)) {
            $games->push($this->tournament->game);
        }

        return view('livewire.admin.tournament-create', [
            'games' => $games,
            'hasJoinedEntries' => $this->hasJoinedEntries(),
        ]);
    }
}
