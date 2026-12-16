<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Worker or Result Maker assigned to one game — the sole source of truth for "assigned
 * games" in both dashboards. See StaffUser::gameAssignments().
 */
#[Fillable(['staff_user_id', 'game_id', 'assigned_by_staff_id'])]
class StaffGameAssignment extends Model
{
    /**
     * @return BelongsTo<StaffUser, $this>
     */
    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class);
    }

    /**
     * @return BelongsTo<Game, $this>
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * @return BelongsTo<StaffUser, $this>
     */
    public function assignedByStaff(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class, 'assigned_by_staff_id');
    }
}
