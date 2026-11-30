<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The room ID/password a TournamentCredential held immediately before an update — see
 * UpdateTournamentCredentialAction. Never created by the first release, which has no prior
 * version to keep.
 */
#[Fillable(['tournament_credential_id', 'room_id', 'room_password', 'changed_by_staff_id'])]
class TournamentCredentialRevision extends Model
{
    protected function casts(): array
    {
        return [
            'room_id' => 'encrypted',
            'room_password' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<TournamentCredential, $this>
     */
    public function credential(): BelongsTo
    {
        return $this->belongsTo(TournamentCredential::class, 'tournament_credential_id');
    }

    /**
     * @return BelongsTo<StaffUser, $this>
     */
    public function changedByStaff(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class, 'changed_by_staff_id');
    }
}
