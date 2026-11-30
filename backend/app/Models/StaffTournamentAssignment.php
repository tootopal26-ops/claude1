<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Worker or Result Maker assigned to one tournament — the sole source of truth for
 * "assigned tournaments" in both dashboards. See StaffUser::tournamentAssignments().
 */
#[Fillable(['staff_user_id', 'tournament_id', 'assigned_by_staff_id'])]
class StaffTournamentAssignment extends Model
{
    /**
     * @return BelongsTo<StaffUser, $this>
     */
    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class);
    }

    /**
     * @return BelongsTo<Tournament, $this>
     */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    /**
     * @return BelongsTo<StaffUser, $this>
     */
    public function assignedByStaff(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class, 'assigned_by_staff_id');
    }
}
