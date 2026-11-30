<?php

namespace Tests\Feature\Tournament;

use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentHistoryVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tournament_hidden_from_history_is_excluded_from_the_players_completed_tab(): void
    {
        $player = User::factory()->create();
        $visible = Tournament::factory()->create(['status' => 'cancelled', 'cancellation_reason' => 'min_players_not_met', 'completed_at' => now()->subHour()]);
        $hidden = Tournament::factory()->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'min_players_not_met',
            'completed_at' => now()->subHours(30),
            'history_hidden_at' => now()->subHours(6),
        ]);

        $response = $this->actingAs($player, 'sanctum')
            ->getJson('/api/v1/tournaments?status=completed')
            ->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($visible->id, $ids);
        $this->assertNotContains($hidden->id, $ids);
        $response->assertJsonPath('meta.counts.completed', 1);
    }

    public function test_the_cancellation_reason_is_exposed_to_joined_players(): void
    {
        $player = User::factory()->create();
        $tournament = Tournament::factory()->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'Room credentials not published within 5 minutes',
        ]);

        $this->actingAs($player, 'sanctum')
            ->getJson("/api/v1/tournaments/{$tournament->id}")
            ->assertOk()
            ->assertJsonPath('data.cancellation_reason', 'Room credentials not published within 5 minutes');
    }

    public function test_a_hidden_tournament_is_also_excluded_from_the_admin_tournament_list(): void
    {
        $admin = StaffUser::factory()->superAdmin()->create();
        $visible = Tournament::factory()->create(['status' => 'cancelled', 'cancellation_reason' => 'min_players_not_met', 'completed_at' => now()->subHour()]);
        $hidden = Tournament::factory()->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'min_players_not_met',
            'completed_at' => now()->subHours(30),
            'history_hidden_at' => now()->subHours(6),
        ]);

        $response = $this->actingAs($admin, 'staff')->get(route('admin.tournaments.index'))->assertOk();

        $response->assertSee($visible->title);
        $response->assertDontSee($hidden->title);
    }
}
