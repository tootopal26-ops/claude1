<?php

namespace Tests\Feature;

use App\Livewire\Admin\TournamentCreate;
use App\Models\Game;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTournamentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_create_a_solo_tournament(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $game = Game::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentCreate::class)
            ->set('game_id', $game->id)
            ->set('title', 'Friday Night Solo')
            ->set('entry_fee', 0)
            ->set('total_slots', 48)
            ->set('scheduled_start_at', now()->addDay()->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertRedirect(route('admin.tournaments.index'));

        $this->assertDatabaseHas('tournaments', [
            'title' => 'Friday Night Solo',
            'mode' => 'solo',
            'status' => 'upcoming',
        ]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.created']);
    }

    public function test_the_entries_page_lists_everyone_who_joined(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create(['total_slots' => 2]);
        $user = User::factory()->create(['username' => 'joined_player']);

        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'user_id' => $user->id,
        ]);
        $entry->players()->create(['slot_number' => 1, 'in_game_name' => 'ProPlayer', 'uid' => '123456']);

        $response = $this->actingAs($staff, 'staff')->get(route('admin.tournaments.entries', $tournament));

        $response->assertOk()
            ->assertSee('joined_player')
            ->assertSee('ProPlayer');
    }

    public function test_the_entries_page_lists_teams_by_slot_number_with_legacy_entries_last(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create(['total_slots' => 10]);

        $late = TournamentEntry::factory()->create(['tournament_id' => $tournament->id, 'slot_number' => 9]);
        $late->players()->create(['slot_number' => 1, 'in_game_name' => 'SlotNine']);

        $early = TournamentEntry::factory()->create(['tournament_id' => $tournament->id, 'slot_number' => 2]);
        $early->players()->create(['slot_number' => 1, 'in_game_name' => 'SlotTwo']);

        // Booked before slot selection existed — no slot_number at all.
        $legacy = TournamentEntry::factory()->create(['tournament_id' => $tournament->id, 'slot_number' => null]);
        $legacy->players()->create(['slot_number' => 1, 'in_game_name' => 'NoSlot']);

        $response = $this->actingAs($staff, 'staff')->get(route('admin.tournaments.entries', $tournament));

        $response->assertOk()->assertSeeInOrder(['SlotTwo', 'SlotNine', 'NoSlot']);
    }

    /**
     * A Livewire action is a separate AJAX endpoint from the page's
     * initial GET, so route middleware alone doesn't gate it — the
     * component must check permission itself.
     */
    public function test_saving_is_denied_without_tournaments_manage_even_via_a_direct_livewire_call(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);
        $game = Game::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentCreate::class)
            ->set('game_id', $game->id)
            ->set('title', 'Should Not Save')
            ->set('entry_fee', 0)
            ->set('total_slots', 48)
            ->set('scheduled_start_at', now()->addDay()->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseMissing('tournaments', ['title' => 'Should Not Save']);
    }
}
