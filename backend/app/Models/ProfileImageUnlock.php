<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'profile_image_id', 'price_paid', 'wallet_ledger_entry_id'])]
class ProfileImageUnlock extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'price_paid' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ProfileImage, $this>
     */
    public function profileImage(): BelongsTo
    {
        return $this->belongsTo(ProfileImage::class);
    }
}
