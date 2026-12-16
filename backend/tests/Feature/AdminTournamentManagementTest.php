<?php

namespace Tests\Feature;

use App\Livewire\Admin\TournamentCreate;
use App\Livewire\Admin\TournamentList;
use App\Models\Game;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentCredential;
use App\Models\TournamentEntry;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTournamentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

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

    public function test_copying_a_tournament_creates_a_fresh_one_with_a_new_date_and_no_old_room_credentials_or_entries(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $source = Tournament::factory()->create([
            'title' => 'Weekly Showdown',
            'total_slots' => 32,
            'entry_fee' => '5.00',
            'prize_pool' => '100.00',
            'status' => 'completed',
        ]);
        TournamentCredential::create(['tournament_id' => $source->id, 'room_id' => 'SECRET1', 'room_password' => 'pw123']);
        TournamentEntry::factory()->create(['tournament_id' => $source->id]);

        $newDate = now()->addDays(3)->format('Y-m-d\TH:i');

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentList::class)
            ->call('openCopy', $source->id)
            ->set('copyScheduledAt', $newDate)
            ->call('confirmCopy')
            ->assertHasNoErrors();

        $copy = Tournament::where('title', 'Weekly Showdown')->where('id', '!=', $source->id)->firstOrFail();

        $this->assertSame('upcoming', $copy->status);
        $this->assertSame('32', (string) $copy->total_slots);
        $this->assertSame('5.00', (string) $copy->entry_fee);
        $this->assertSame('100.00', (string) $copy->prize_pool);
        $this->assertNull($copy->credential);
        $this->assertSame(0, $copy->entries()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.copied']);
    }

    public function test_copying_a_tournament_requires_a_future_date(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $source = Tournament::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentList::class)
            ->call('openCopy', $source->id)
            ->set('copyScheduledAt', now()->subDay()->format('Y-m-d\TH:i'))
            ->call('confirmCopy')
            ->assertHasErrors('copyScheduledAt');
    }

    public function test_copying_is_denied_without_tournaments_manage_even_via_a_direct_livewire_call(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);
        $source = Tournament::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentList::class)
            ->call('openCopy', $source->id)
            ->assertForbidden();
    }

    public function test_an_admin_can_correct_room_credentials_past_the_workers_5_minute_window(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create();
        TournamentCredential::create(['tournament_id' => $tournament->id, 'room_id' => 'OLDROOM', 'room_password' => 'oldpass']);

        Carbon::setTestNow('2026-01-01 11:00:00');

        Livewire::actingAs($admin, 'staff')
            ->test(TournamentList::class)
            ->call('openEditCredentials', $tournament->id)
            ->set('editRoomId', 'NEWROOM')
            ->call('confirmEditCredentials')
            ->assertSet('credentialError', null);

        $this->assertSame('NEWROOM', $tournament->fresh()->credential->room_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.credentials_updated']);
    }

    public function test_a_manager_can_also_correct_room_credentials_past_the_workers_5_minute_window(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $manager = StaffUser::factory()->create(['role' => RolePermissions::MANAGER]);
        $tournament = Tournament::factory()->create();
        TournamentCredential::create(['tournament_id' => $tournament->id, 'room_id' => 'OLDROOM', 'room_password' => 'oldpass']);

        Carbon::setTestNow('2026-01-01 11:00:00');

        Livewire::actingAs($manager, 'staff')
            ->test(TournamentList::class)
            ->call('openEditCredentials', $tournament->id)
            ->set('editRoomPassword', 'newpass')
            ->call('confirmEditCredentials')
            ->assertSet('credentialError', null);

        $this->assertSame('newpass', $tournament->fresh()->credential->room_password);
    }

    public function test_correcting_room_credentials_is_denied_without_tournaments_manage(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);
        $tournament = Tournament::factory()->create();
        TournamentCredential::create(['tournament_id' => $tournament->id, 'room_id' => 'OLDROOM', 'room_password' => 'oldpass']);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentList::class)
            ->call('openEditCredentials', $tournament->id)
            ->assertForbidden();
    }

    public function test_editing_an_upcoming_tournament_prefills_its_current_values_and_saves_changes(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $game = Game::factory()->create();
        $tournament = Tournament::factory()->create([
            'game_id' => $game->id,
            'title' => 'Old Title',
            'status' => 'upcoming',
            'total_slots' => 32,
            'required_ad_tickets' => 0,
        ]);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentCreate::class, ['tournament' => $tournament])
            ->assertSet('title', 'Old Title')
            ->assertSet('total_slots', 32)
            ->set('title', 'New Title')
            ->set('total_slots', 64)
            ->call('save')
            ->assertRedirect(route('admin.tournaments.index'));

        $tournament->refresh();
        $this->assertSame('New Title', $tournament->title);
        $this->assertSame(64, $tournament->total_slots);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.edited']);
    }

    public function test_editing_a_tournament_with_joined_entries_locks_entry_fee_tickets_and_prize_pool(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'entry_fee' => '10.00',
            'required_ad_tickets' => 0,
            'prize_pool' => '50.00',
            'title' => 'Has Players',
        ]);
        TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentCreate::class, ['tournament' => $tournament])
            ->assertSet('entry_mode', 'paid')
            ->set('title', 'Renamed')
            ->set('entry_fee', 999)
            ->set('prize_pool', 999)
            ->call('save')
            ->assertRedirect(route('admin.tournaments.index'));

        $tournament->refresh();
        $this->assertSame('Renamed', $tournament->title);
        $this->assertSame('10.00', (string) $tournament->entry_fee);
        $this->assertSame('50.00', (string) $tournament->prize_pool);
    }

    public function test_a_non_upcoming_tournament_cannot_be_edited(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create(['status' => 'completed']);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentCreate::class, ['tournament' => $tournament])
            ->assertForbidden();
    }

    public function test_editing_is_denied_without_tournaments_manage_even_via_a_direct_livewire_call(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);
        $tournament = Tournament::factory()->create(['status' => 'upcoming', 'title' => 'Untouched', 'required_ad_tickets' => 0]);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentCreate::class, ['tournament' => $tournament])
            ->set('title', 'Should Not Save')
            ->call('save')
            ->assertForbidden();

        $this->assertSame('Untouched', $tournament->fresh()->title);
    }

    public function test_deleting_an_upcoming_tournament_with_no_entries_removes_it(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create(['status' => 'upcoming', 'title' => 'Doomed']);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentList::class)
            ->call('deleteTournament', $tournament->id);

        $this->assertDatabaseMissing('tournaments', ['id' => $tournament->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.deleted']);
    }

    public function test_an_upcoming_tournament_with_a_joined_entry_cannot_be_deleted(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);
        TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentList::class)
            ->call('deleteTournament', $tournament->id)
            ->assertForbidden();

        $this->assertDatabaseHas('tournaments', ['id' => $tournament->id]);
    }

    public function test_a_non_upcoming_tournament_cannot_be_deleted(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create(['status' => 'completed']);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentList::class)
            ->call('deleteTournament', $tournament->id)
            ->assertForbidden();

        $this->assertDatabaseHas('tournaments', ['id' => $tournament->id]);
    }

    public function test_deleting_is_denied_without_tournaments_manage_even_via_a_direct_livewire_call(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);

        Livewire::actingAs($staff, 'staff')
            ->test(TournamentList::class)
            ->call('deleteTournament', $tournament->id)
            ->assertForbidden();

        $this->assertDatabaseHas('tournaments', ['id' => $tournament->id]);
    }
}
