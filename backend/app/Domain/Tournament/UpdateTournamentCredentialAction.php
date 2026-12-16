<?php

namespace App\Domain\Tournament;

use App\Domain\Notifications\NotificationService;
use App\Models\AuditLog;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentCredentialRevision;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates an already-released Room ID/Password — the sibling of ReleaseCredentialsAction,
 * which only ever runs once per tournament. The previous value is kept as a
 * TournamentCredentialRevision before being overwritten, so staff can see what it used to be.
 * Logs a distinct action ('tournament.credentials_updated', not '...released') specifically so
 * this can never generate a second salary event for the same tournament — see
 * GenerateStaffSalaryEventsAction, which only pays a Worker's rule for the original release.
 *
 * A Worker-role account may only correct a mistaken Room ID/Password during the first 5
 * minutes after the credential row was first created (its created_at, which editing itself
 * never touches). Past that window a Worker is blocked outright — the spec's "authorized
 * Admin/Manager exceptional correction" path is a separate, not-yet-built flow, so this
 * restriction is scoped to the Worker role rather than to every caller.
 */
class UpdateTournamentCredentialAction
{
    public const int WORKER_EDIT_WINDOW_MINUTES = 5;

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * @throws ValidationException
     */
    public function execute(Tournament $tournament, ?string $roomId, ?string $roomPassword, StaffUser $actor): void
    {
        DB::transaction(function () use ($tournament, $roomId, $roomPassword, $actor) {
            $credential = $tournament->credential()->lockForUpdate()->first();

            if ($credential === null) {
                throw ValidationException::withMessages([
                    'tournament' => 'Credentials have not been released yet for this tournament.',
                ]);
            }

            if ($actor->role === RolePermissions::WORKER) {
                $deadline = $credential->created_at->copy()->addMinutes(self::WORKER_EDIT_WINDOW_MINUTES);

                if (now()->greaterThan($deadline)) {
                    throw ValidationException::withMessages([
                        'tournament' => 'The '.self::WORKER_EDIT_WINDOW_MINUTES.'-minute window to correct the Room ID/Password has passed. Ask an Admin or Manager to make this correction.',
                    ]);
                }
            }

            TournamentCredentialRevision::create([
                'tournament_credential_id' => $credential->id,
                'room_id' => $credential->room_id,
                'room_password' => $credential->room_password,
                'changed_by_staff_id' => $actor->id,
            ]);

            $changed = [];
            if ($roomId !== null && $roomId !== '') {
                $credential->room_id = $roomId;
                $changed[] = 'room_id';
            }
            if ($roomPassword !== null && $roomPassword !== '') {
                $credential->room_password = $roomPassword;
                $changed[] = 'room_password';
            }

            if ($changed === []) {
                throw ValidationException::withMessages([
                    'tournament' => 'Enter a new Room ID, Room Password, or both.',
                ]);
            }

            $credential->save();

            AuditLog::record('tournament.credentials_updated', $actor, $tournament, ['changed' => $changed]);
        });

        $participants = $tournament->entries()->where('status', 'confirmed')->with('user')->get()->pluck('user');

        if ($participants->isNotEmpty()) {
            $this->notifications->notify(
                recipients: $participants,
                type: 'tournament.credentials_updated',
                title: 'Room details were updated',
                body: "The room ID and/or password for {$tournament->title} have been updated. Check the app for the latest details.",
                data: ['tournament_id' => (string) $tournament->id, 'deep_link' => "tournament/{$tournament->id}"],
                idempotencyKey: 'tournament.credentials_updated:'.$tournament->id.':'.now()->timestamp,
            );
        }
    }
}
