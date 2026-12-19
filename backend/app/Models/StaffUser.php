<?php

namespace App\Models;

use App\Support\RolePermissions;
use Database\Factories\StaffUserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['display_name', 'username', 'password', 'permission_preset_id', 'is_active', 'theme'])]
#[Hidden(['password', 'remember_token'])]
class StaffUser extends Authenticatable
{
    /** @use HasFactory<StaffUserFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'fixed_salary_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<PermissionPreset, $this>
     */
    public function permissionPreset(): BelongsTo
    {
        return $this->belongsTo(PermissionPreset::class);
    }

    public function hasPermission(string $key): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        if ($this->role !== null) {
            return in_array($key, RolePermissions::for($this->role), true);
        }

        return $this->permissionPreset?->permissions->contains('key', $key) ?? false;
    }

    public function isRoleScoped(): bool
    {
        return $this->role !== null;
    }

    /**
     * 'light' or 'dark'. Light is the default (a fresh account's `theme` is
     * null) — see the Appearance section in Settings.
     */
    public function resolvedTheme(): string
    {
        return $this->theme === 'dark' ? 'dark' : 'light';
    }

    /**
     * Bump this so every currently-logged-in session for this account is
     * forced to re-authenticate on its next request (see
     * EnsureStaffSecurityVersionIsCurrent). Call after changing anything
     * that affects what this account can do or whether it can log in at
     * all: permission preset, super-admin flag, active status, password.
     */
    public function invalidateActiveSessions(): void
    {
        $this->increment('security_version');
    }

    /**
     * @return HasMany<StaffSalaryRule, $this>
     */
    public function salaryRules(): HasMany
    {
        return $this->hasMany(StaffSalaryRule::class);
    }

    /**
     * @return HasMany<StaffSalaryEvent, $this>
     */
    public function salaryEvents(): HasMany
    {
        return $this->hasMany(StaffSalaryEvent::class);
    }

    /**
     * @return HasMany<StaffSalarySettlement, $this>
     */
    public function salarySettlements(): HasMany
    {
        return $this->hasMany(StaffSalarySettlement::class);
    }

    /**
     * Games this Worker or Result Maker may act on — see StaffGameAssignment. Empty for
     * every other role. A Worker holds exactly one row; a Result Maker may hold several.
     *
     * @return HasMany<StaffGameAssignment, $this>
     */
    public function gameAssignments(): HasMany
    {
        return $this->hasMany(StaffGameAssignment::class);
    }

    public function isAssignedToGame(int $gameId): bool
    {
        return $this->gameAssignments()->where('game_id', $gameId)->exists();
    }
}
