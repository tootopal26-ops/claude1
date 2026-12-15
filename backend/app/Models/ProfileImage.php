<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['image_asset_id', 'price_coins', 'is_active', 'display_order'])]
class ProfileImage extends Model
{
    protected function casts(): array
    {
        return [
            'price_coins' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<StorageAsset, $this>
     */
    public function imageAsset(): BelongsTo
    {
        return $this->belongsTo(StorageAsset::class, 'image_asset_id');
    }

    /**
     * @return HasMany<ProfileImageUnlock, $this>
     */
    public function unlocks(): HasMany
    {
        return $this->hasMany(ProfileImageUnlock::class);
    }

    public function isFree(): bool
    {
        return $this->price_coins < 1;
    }

    /**
     * Images the app offers: enabled, in admin order.
     *
     * @param  Builder<ProfileImage>  $query
     */
    public function scopeVisibleInApp(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('display_order')->orderBy('id');
    }
}
