<?php

namespace Tests\Feature\Staff;

use App\Domain\StaffSalary\GenerateStaffSalaryEventsAction;
use App\Domain\Tournament\UpdateTournamentCredentialAction;
use App\Livewire\Staff\WorkerDashboard;
use App\Models\StaffGameAssignment;
use App\Models\StaffSalaryEvent;
use App\Models\StaffSalaryRule;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentCredentialRevision;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class WorkerRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function worker(): StaffUser
    {
        return StaffUser::factory()->create(['role' => RolePermissions::WORKER]);
    }

    private function assign(StaffUser $worker, Tournament $tournament): void
    {
        StaffGameAssignment::create([
            'staff_user_id' => $worker->id,
            'game_id' => $tournament->game_id,
            'assigned_by_staff_id' => StaffUser::factory()->create(['is_super_admin' => true])->id,
        ]);
    }

    public function test_a_worker_only_sees_tournaments_assigned_to_them(): void
    {
        $worker = $this->worker();
        $assigned = Tournament::factory()->create(['status' => 'upcoming']);
        $notAssigned = Tournament::factory()->create(['status' => 'upcoming']);
        $this->assign($worker, $assigned);

        Livewire::actingAs($worker, 'staff')
            ->test(WorkerDashboard::class)
            ->assertSee($assigned->title)
            ->assertDontSee($notAssigned->title);
    }

    public function test_a_worker_cannot_publish_credentials_for_an_unassigned_tournament_via_the_action_itself(): void
    {
        $worker = $this->worker();
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);

        // Not assigned — attempting to drive the publish flow directly (as if the worker
        // guessed/typed another tournament's ID into the Livewire request) must be rejected
        // by the action method itself, not merely by the tournament never being listed.
        Livewire::actingAs($worker, 'staff')
            ->test(WorkerDashboard::class)
            ->call('openPublish', $tournament->id)
            ->assertForbidden();

        $this->assertNull($tournament->fresh()->credentials_released_at);
    }

    public function test_a_worker_can_publish_room_credentials_for_an_assigned_tournament(): void
    {
        $worker = $this->worker();
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);
        $this->assign($worker, $tournament);
        StaffSalaryRule::create(['staff_user_id' => $worker->id, 'action_type' => 'tournament.credentials_released', 'amount_per_action' => '20.00']);

        Livewire::actingAs($worker, 'staff')
            ->test(WorkerDashboard::class)
            ->call('openPublish', $tournament->id)
            ->set('roomId', 'ROOM42')
            ->set('roomPassword', 'secret42')
            ->call('publish');

        $tournament->refresh();
        $this->assertSame('ROOM42', $tournament->credential->room_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.credentials_released', 'actor_id' => $worker->id]);
    }

    public function test_salary_is_paid_once_on_first_publish_but_never_again_on_updates(): void
    {
        $worker = $this->worker();
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);
        $this->assign($worker, $tournament);
        StaffSalaryRule::create(['staff_user_id' => $worker->id, 'action_type' => 'tournament.credentials_released', 'amount_per_action' => '20.00']);

        $component = Livewire::actingAs($worker, 'staff')->test(WorkerDashboard::class);
        $component->call('openPublish', $tournament->id)
            ->set('roomId', 'ROOM1')
            ->set('roomPassword', 'pass1')
            ->call('publish');

        app(GenerateStaffSalaryEventsAction::class)->execute();
        $this->assertSame(1, StaffSalaryEvent::where('staff_user_id', $worker->id)->count());

        // Updating the already-released credentials is a distinct audit action
        // (tournament.credentials_updated) that no salary rule matches, by design.
        $component->call('openUpdate', $tournament->id)
            ->set('updateRoomId', 'ROOM2')
            ->set('updateRoomPassword', '')
            ->call('update');

        app(GenerateStaffSalaryEventsAction::class)->execute();
        $this->assertSame(1, StaffSalaryEvent::where('staff_user_id', $worker->id)->count());

        $revision = TournamentCredentialRevision::where('tournament_credential_id', $tournament->credential->id)->firstOrFail();
        $this->assertSame('ROOM1', $revision->room_id);
        $this->assertSame('ROOM2', $tournament->fresh()->credential->room_id);
    }

    public function test_a_worker_moved_off_the_role_loses_access_even_with_a_stale_assignment_row(): void
    {
        $worker = $this->worker();
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);
        $this->assign($worker, $tournament);

        // The assignment row is never cleaned up, but the account no longer holds the Worker
        // role (e.g. reassigned to Customer Support) — isAssignedToTournament() alone must
        // never be enough.
        $worker->role = RolePermissions::CUSTOMER_SUPPORT;
        $worker->save();

        Livewire::actingAs($worker, 'staff')
            ->test(WorkerDashboard::class)
            ->assertForbidden();
    }

    public function test_updating_credentials_before_any_release_is_rejected(): void
    {
        $worker = $this->worker();
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);
        $this->assign($worker, $tournament);

        Livewire::actingAs($worker, 'staff')
            ->test(WorkerDashboard::class)
            ->call('openUpdate', $tournament->id)
            ->set('updateRoomId', 'ROOM1')
            ->call('update')
            ->assertSet('formError', 'Credentials have not been released yet for this tournament.');
    }

    public function test_a_worker_can_still_correct_credentials_within_the_5_minute_window(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $worker = $this->worker();
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);
        $this->assign($worker, $tournament);

        Livewire::actingAs($worker, 'staff')->test(WorkerDashboard::class)
            ->call('openPublish', $tournament->id)
            ->set('roomId', 'ROOM1')
            ->set('roomPassword', 'pass1')
            ->call('publish');

        Carbon::setTestNow('2026-01-01 10:04:59');

        Livewire::actingAs($worker, 'staff')->test(WorkerDashboard::class)
            ->call('openUpdate', $tournament->id)
            ->set('updateRoomId', 'ROOM2')
            ->call('update')
            ->assertSet('formError', null);

        $this->assertSame('ROOM2', $tournament->fresh()->credential->room_id);
    }

    public function test_a_worker_cannot_correct_credentials_after_the_5_minute_window(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $worker = $this->worker();
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);
        $this->assign($worker, $tournament);

        Livewire::actingAs($worker, 'staff')->test(WorkerDashboard::class)
            ->call('openPublish', $tournament->id)
            ->set('roomId', 'ROOM1')
            ->set('roomPassword', 'pass1')
            ->call('publish');

        Carbon::setTestNow('2026-01-01 10:05:01');

        Livewire::actingAs($worker, 'staff')->test(WorkerDashboard::class)
            ->call('openUpdate', $tournament->id)
            ->set('updateRoomId', 'ROOM2')
            ->call('update')
            ->assertSet('formError', fn ($error) => str_contains($error, '5-minute window'));

        $this->assertSame('ROOM1', $tournament->fresh()->credential->room_id);
    }

    public function test_the_5_minute_window_does_not_bind_a_non_worker_actor(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $worker = $this->worker();
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);
        $this->assign($worker, $tournament);

        Livewire::actingAs($worker, 'staff')->test(WorkerDashboard::class)
            ->call('openPublish', $tournament->id)
            ->set('roomId', 'ROOM1')
            ->set('roomPassword', 'pass1')
            ->call('publish');

        Carbon::setTestNow('2026-01-01 11:00:00');

        app(UpdateTournamentCredentialAction::class)->execute($tournament->fresh(), 'ROOM2', null, $admin);

        $this->assertSame('ROOM2', $tournament->fresh()->credential->room_id);
    }
}
