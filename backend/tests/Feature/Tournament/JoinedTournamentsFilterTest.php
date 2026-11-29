<?php

namespace Tests\Feature\Tournament;

use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JoinedTournamentsFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_joined_lists_only_the_players_confirmed_entries_with_matching_counts(): void
    {
        $player = User::factory()->create();
        $mine = Tournament::factory()->create(['status' => 'upcoming']);
        $mineDone = Tournament::factory()->create(['status' => 'completed']);
        $cancelledEntry = Tournament::factory()->create(['status' => 'upcoming']);
        Tournament::factory()->create(['status' => 'upcoming']);

        TournamentEntry::factory()->create(['tournament_id' => $mine->id, 'user_id' => $player->id]);
        TournamentEntry::factory()->create(['tournament_id' => $mineDone->id, 'user_id' => $player->id]);
        TournamentEntry::factory()->create(['tournament_id' => $cancelledEntry->id, 'user_id' => $player->id, 'status' => 'cancelled']);
        TournamentEntry::factory()->create(['tournament_id' => $mine->id]);

        Sanctum::actingAs($player);

        $response = $this->getJson('/api/v1/tournaments?joined=1')->assertOk();
        $this->assertEqualsCanonicalizing([$mine->id, $mineDone->id], collect($response->json('data'))->pluck('id')->all());
        $response->assertJsonPath('meta.counts', ['upcoming' => 1, 'ongoing' => 0, 'completed' => 1]);

        $this->getJson('/api/v1/tournaments?joined=1&status=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mineDone->id);

        // Without the filter nothing changes.
        $this->getJson('/api/v1/tournaments')->assertOk()->assertJsonPath('meta.counts.upcoming', 3);
    }

    /**
     * The Home status cards ask for `joined=1`: a player must only ever get their own joins,
     * never a tournament that only somebody else joined.
     */
    public function test_a_player_never_sees_tournaments_that_only_someone_else_joined(): void
    {
        $joiner = User::factory()->create();
        $bystander = User::factory()->create();
        $tournaments = [
            'upcoming' => Tournament::factory()->create(['status' => 'upcoming']),
            'ongoing' => Tournament::factory()->create(['status' => 'ongoing']),
            'completed' => Tournament::factory()->create(['status' => 'completed']),
        ];

        foreach ($tournaments as $tournament) {
            TournamentEntry::factory()->create(['tournament_id' => $tournament->id, 'user_id' => $joiner->id]);
        }

        $this->actingAs($bystander, 'sanctum')
            ->getJson('/api/v1/tournaments?joined=1')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.counts', ['upcoming' => 0, 'ongoing' => 0, 'completed' => 0]);

        foreach (array_keys($tournaments) as $status) {
            $this->actingAs($bystander, 'sanctum')
                ->getJson("/api/v1/tournaments?joined=1&status={$status}")
                ->assertOk()
                ->assertJsonCount(0, 'data');
        }

        foreach ($tournaments as $status => $tournament) {
            $this->actingAs($joiner, 'sanctum')
                ->getJson("/api/v1/tournaments?joined=1&status={$status}")
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $tournament->id)
                ->assertJsonPath('meta.counts', ['upcoming' => 1, 'ongoing' => 1, 'completed' => 1]);
        }
    }

    /**
     * A tournament shows up in the joined list the moment a join succeeds, and a join that
     * is refused leaves it out.
     */
    public function test_a_tournament_appears_in_the_joined_list_only_after_a_successful_join(): void
    {
        $player = User::factory()->create();
        $free = Tournament::factory()->create(['status' => 'upcoming']);
        $unaffordable = Tournament::factory()->paid(50)->create(['status' => 'upcoming']);

        $this->actingAs($player, 'sanctum')
            ->getJson('/api/v1/tournaments?joined=1&status=upcoming')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.counts.upcoming', 0);

        $this->actingAs($player, 'sanctum')
            ->postJson("/api/v1/tournaments/{$free->id}/join", ['slot_number' => 1, 'players' => [['in_game_name' => 'ShadowStrike', 'uid' => null]]])
            ->assertCreated();

        $this->actingAs($player, 'sanctum')
            ->postJson("/api/v1/tournaments/{$unaffordable->id}/join", ['slot_number' => 1, 'players' => [['in_game_name' => 'ShadowStrike', 'uid' => null]]])
            ->assertStatus(422);

        $this->actingAs($player, 'sanctum')
            ->getJson('/api/v1/tournaments?joined=1&status=upcoming')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $free->id)
            ->assertJsonPath('meta.counts.upcoming', 1);
    }
}
