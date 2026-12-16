<?php

namespace Tests\Feature\Staff;

use App\Domain\StaffSalary\GenerateStaffSalaryEventsAction;
use App\Livewire\Admin\TournamentResults;
use App\Models\StaffGameAssignment;
use App\Models\StaffSalaryEvent;
use App\Models\StaffSalaryRule;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ResultMakerRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function resultMaker(): StaffUser
    {
        return StaffUser::factory()->create(['role' => RolePermissions::RESULT_MAKER]);
    }

    private function assign(StaffUser $staff, Tournament $tournament): void
    {
        StaffGameAssignment::create([
            'staff_user_id' => $staff->id,
            'game_id' => $tournament->game_id,
            'assigned_by_staff_id' => StaffUser::factory()->create(['is_super_admin' => true])->id,
        ]);
    }

    public function test_a_result_maker_cannot_score_a_tournament_they_are_not_assigned_to(): void
    {
        $resultMaker = $this->resultMaker();
        $tournament = Tournament::factory()->create(['status' => 'ongoing']);

        Livewire::actingAs($resultMaker, 'staff')
            ->test(TournamentResults::class, ['tournament' => $tournament])
            ->assertForbidden();
    }

    public function test_kills_position_and_prize_are_independently_optional_and_kill_reward_folds_into_final_prize(): void
    {
        $resultMaker = $this->resultMaker();
        $tournament = Tournament::factory()->create(['status' => 'ongoing', 'prize_pool' => '1000.00', 'per_kill_reward' => '5.00']);
        $this->assign($resultMaker, $tournament);
        $entry = TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);

        Livewire::actingAs($resultMaker, 'staff')
            ->test(TournamentResults::class, ['tournament' => $tournament])
            ->set('rows.0.rank', '')
            ->set('rows.0.kills', '4')
            ->set('rows.0.prize_awarded', '10.00')
            ->call('submit')
            ->assertSet('submitError', null);

        $entry->refresh();
        $result = $entry->currentResult();
        $this->assertNull($result->rank);
        $this->assertSame(4, $result->kills);
        // 10.00 entered prize + (4 kills x 5.00 per-kill reward) = 30.00
        $this->assertSame('30.00', $result->prize_awarded);
    }

    public function test_the_prize_pool_cap_is_enforced_server_side_and_never_silently_reduced(): void
    {
        $resultMaker = $this->resultMaker();
        $tournament = Tournament::factory()->create(['status' => 'ongoing', 'prize_pool' => '50.00', 'per_kill_reward' => '0.00']);
        $this->assign($resultMaker, $tournament);
        $entry = TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);

        Livewire::actingAs($resultMaker, 'staff')
            ->test(TournamentResults::class, ['tournament' => $tournament])
            ->set('rows.0.prize_awarded', '999.00')
            ->call('submit')
            ->assertSet('submitError', fn ($error) => str_contains($error, 'exceeds'));

        $this->assertNull($entry->fresh()->currentResult());
    }

    public function test_an_optional_result_notice_is_stored_and_shown(): void
    {
        $resultMaker = $this->resultMaker();
        $tournament = Tournament::factory()->create(['status' => 'ongoing', 'prize_pool' => '100.00']);
        $this->assign($resultMaker, $tournament);
        TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);

        Livewire::actingAs($resultMaker, 'staff')
            ->test(TournamentResults::class, ['tournament' => $tournament])
            ->set('notice', 'Two players were disqualified for teaming.')
            ->call('submit');

        $this->assertSame('Two players were disqualified for teaming.', $tournament->fresh()->result_notice);
    }

    public function test_a_result_maker_can_never_revise_a_result_it_already_published_even_moments_later(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $resultMaker = $this->resultMaker();
        $tournament = Tournament::factory()->create(['status' => 'ongoing', 'prize_pool' => '100.00']);
        $this->assign($resultMaker, $tournament);
        TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);

        Livewire::actingAs($resultMaker, 'staff')
            ->test(TournamentResults::class, ['tournament' => $tournament])
            ->set('rows.0.prize_awarded', '10.00')
            ->call('submit');

        Carbon::setTestNow('2026-01-01 10:00:05');

        Livewire::actingAs($resultMaker, 'staff')
            ->test(TournamentResults::class, ['tournament' => $tournament->fresh()])
            ->set('rows.0.prize_awarded', '20.00')
            ->call('submit')
            ->assertSet('submitError', fn ($error) => str_contains($error, 'final'));

        $this->assertSame('10.00', $tournament->fresh()->entries()->first()->currentResult()->prize_awarded);
    }

    public function test_an_admin_can_still_revise_a_result_a_result_maker_already_published_at_any_time(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $resultMaker = $this->resultMaker();
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $tournament = Tournament::factory()->create(['status' => 'ongoing', 'prize_pool' => '100.00']);
        $this->assign($resultMaker, $tournament);
        TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);

        Livewire::actingAs($resultMaker, 'staff')
            ->test(TournamentResults::class, ['tournament' => $tournament])
            ->set('rows.0.prize_awarded', '10.00')
            ->call('submit');

        Carbon::setTestNow('2026-01-02 10:00:00');

        Livewire::actingAs($admin, 'staff')
            ->test(TournamentResults::class, ['tournament' => $tournament->fresh()])
            ->set('rows.0.prize_awarded', '20.00')
            ->call('submit')
            ->assertSet('submitError', null);

        $this->assertSame('20.00', $tournament->fresh()->entries()->first()->currentResult()->prize_awarded);
    }

    public function test_salary_is_paid_once_on_first_publish_but_never_on_a_revision(): void
    {
        $resultMaker = $this->resultMaker();
        $tournament = Tournament::factory()->create(['status' => 'ongoing', 'prize_pool' => '100.00']);
        $this->assign($resultMaker, $tournament);
        TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);
        StaffSalaryRule::create(['staff_user_id' => $resultMaker->id, 'action_type' => 'tournament.results_published', 'amount_per_action' => '15.00']);

        $component = Livewire::actingAs($resultMaker, 'staff')->test(TournamentResults::class, ['tournament' => $tournament]);
        $component->set('rows.0.prize_awarded', '10.00')->call('submit');

        app(GenerateStaffSalaryEventsAction::class)->execute();
        $this->assertSame(1, StaffSalaryEvent::where('staff_user_id', $resultMaker->id)->count());

        $component = Livewire::actingAs($resultMaker, 'staff')->test(TournamentResults::class, ['tournament' => $tournament->fresh()]);
        $component->set('rows.0.prize_awarded', '20.00')->call('submit');

        app(GenerateStaffSalaryEventsAction::class)->execute();
        $this->assertSame(1, StaffSalaryEvent::where('staff_user_id', $resultMaker->id)->count());
    }
}
