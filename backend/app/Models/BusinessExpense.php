<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A manually recorded, real business cost (hosting, salaries paid outside the staff
 * salary module, marketing, gateway charges, etc.) — the only expense figure the Net
 * Profit calculation in ProfitAndLossService ever subtracts. Nothing here is inferred
 * or estimated; an admin enters it, dated to when it was actually incurred.
 */
#[Fillable(['expense_date', 'title', 'amount', 'category', 'notes', 'recorded_by_staff_id'])]
class BusinessExpense extends Model
{
    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<StaffUser, $this>
     */
    public function recordedByStaff(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class, 'recorded_by_staff_id');
    }
}
