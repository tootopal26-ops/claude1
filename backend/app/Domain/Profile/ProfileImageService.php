<?php

namespace App\Domain\Profile;

use App\Domain\Media\AvatarImageProcessor;
use App\Domain\Storage\StorageService;
use App\Domain\Wallet\InsufficientWalletBalanceException;
use App\Domain\Wallet\WalletService;
use App\Models\AuditLog;
use App\Models\ProfileImage;
use App\Models\ProfileImageUnlock;
use App\Models\StaffUser;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The admin-curated gallery of profile pictures (free "defaults" and coin-priced ones)
 * and the player-facing purchase/selection flow over it.
 *
 * A picture's image is set once, at creation, and never replaced in place: once a
 * player selects a gallery image, their avatar_asset_id points at that same shared
 * StorageAsset directly (no per-player copy), so swapping the picture under an
 * existing ProfileImage row would silently change every avatar already pointing at
 * it. To change the artwork, retire the old entry (hide or, once unused, delete it)
 * and add a new one.
 */
class ProfileImageService
{
    public function __construct(
        private readonly AvatarImageProcessor $processor,
        private readonly StorageService $storage,
        private readonly WalletService $wallet,
    ) {}

    /**
     * @param  array{price_coins: int, is_active: bool, display_order: int}  $data
     *
     * @throws ValidationException
     */
    public function create(array $data, UploadedFile $file, StaffUser $actor): ProfileImage
    {
        $processed = $this->processor->process($file);

        return DB::transaction(function () use ($data, $processed, $file, $actor) {
            $asset = $this->storage->storeContents($processed['bytes'], $processed['mime'], 'profile_images', $file->getClientOriginalName(), null, $actor);

            $image = ProfileImage::create([
                'image_asset_id' => $asset->id,
                'price_coins' => $data['price_coins'],
                'is_active' => $data['is_active'],
                'display_order' => $data['display_order'],
            ]);

            AuditLog::record('profile_image.created', $actor, $image, ['price_coins' => $image->price_coins, 'is_active' => $image->is_active]);

            return $image;
        });
    }

    /**
     * @param  array{price_coins: int, is_active: bool, display_order: int}  $data
     */
    public function update(ProfileImage $image, array $data, StaffUser $actor): ProfileImage
    {
        $image->update([
            'price_coins' => $data['price_coins'],
            'is_active' => $data['is_active'],
            'display_order' => $data['display_order'],
        ]);

        AuditLog::record('profile_image.updated', $actor, $image, ['price_coins' => $image->price_coins, 'is_active' => $image->is_active]);

        return $image;
    }

    /**
     * @throws ValidationException
     */
    public function delete(ProfileImage $image, StaffUser $actor): void
    {
        if ($image->unlocks()->exists()) {
            throw ValidationException::withMessages(['image' => "This picture has been unlocked by at least one player and can't be deleted. Hide it instead."]);
        }

        if (User::where('avatar_asset_id', $image->image_asset_id)->exists()) {
            throw ValidationException::withMessages(['image' => "At least one player's avatar is currently this picture, so it can't be deleted. Hide it instead."]);
        }

        $asset = $image->imageAsset;
        $id = $image->id;

        DB::transaction(fn () => $image->delete());

        $this->storage->delete($asset, $actor);

        AuditLog::record('profile_image.deleted', $actor, null, ['id' => $id]);
    }

    public function setActive(ProfileImage $image, bool $active, StaffUser $actor): void
    {
        $image->update(['is_active' => $active]);

        AuditLog::record($active ? 'profile_image.enabled' : 'profile_image.disabled', $actor, $image);
    }

    public function move(ProfileImage $image, int $direction, StaffUser $actor): void
    {
        DB::transaction(function () use ($image, $direction, $actor) {
            $ordered = ProfileImage::query()->orderBy('display_order')->orderBy('id')->lockForUpdate()->get()->values();
            $index = $ordered->search(fn (ProfileImage $candidate) => $candidate->id === $image->id);
            $target = $index === false ? false : $index + $direction;

            if ($index === false || $target < 0 || $target >= $ordered->count()) {
                return;
            }

            $list = $ordered->all();
            [$list[$index], $list[$target]] = [$list[$target], $list[$index]];

            foreach (array_values($list) as $position => $item) {
                if ($item->display_order !== $position + 1) {
                    $item->update(['display_order' => $position + 1]);
                }
            }

            AuditLog::record('profile_image.reordered', $actor, $image, ['direction' => $direction > 0 ? 'down' : 'up']);
        });
    }

    /**
     * Every visible image with this player's view of it: price (null once free),
     * whether they can use it (free or bought) and whether it is their avatar now.
     *
     * @return list<array<string, mixed>>
     */
    public function catalogFor(User $user): array
    {
        $owned = ProfileImageUnlock::query()->where('user_id', $user->id)->pluck('profile_image_id')->flip();

        return ProfileImage::query()->visibleInApp()->with('imageAsset')->get()
            ->map(fn (ProfileImage $image) => $this->describe($image, $user, $owned->has($image->id)))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function statusFor(User $user, ProfileImage $image): array
    {
        return $this->describe($image, $user, ProfileImageUnlock::query()->where('user_id', $user->id)->where('profile_image_id', $image->id)->exists());
    }

    /**
     * @throws ValidationException
     */
    public function select(User $user, ProfileImage $image): User
    {
        if (! $image->is_active) {
            throw ValidationException::withMessages(['image' => "That picture isn't available."]);
        }

        if (! $image->isFree() && ! ProfileImageUnlock::query()->where('user_id', $user->id)->where('profile_image_id', $image->id)->exists()) {
            throw ValidationException::withMessages(['image' => 'Unlock this picture before using it.']);
        }

        $user->avatar_asset_id = $image->image_asset_id;
        $user->save();

        AuditLog::record('profile.avatar_selected_from_gallery', $user, $user, ['profile_image_id' => $image->id]);

        return $user->refresh();
    }

    public function unlock(User $user, ProfileImage $image, ?int $expectedPrice = null): ProfileImageUnlockOutcome
    {
        if (! $image->is_active) {
            return new ProfileImageUnlockOutcome('unknown_image', $image->id);
        }

        if ($user->is_banned) {
            return new ProfileImageUnlockOutcome('ineligible', $image->id);
        }

        return DB::transaction(function () use ($user, $image, $expectedPrice) {
            // Serializes this player's purchases (and every other wallet operation of theirs).
            $wallet = Wallet::query()->lockForUpdate()->firstOrCreate(['user_id' => $user->id]);

            if (ProfileImageUnlock::query()->where('user_id', $user->id)->where('profile_image_id', $image->id)->exists()) {
                return new ProfileImageUnlockOutcome('already_unlocked', $image->id);
            }

            if ($image->isFree()) {
                return new ProfileImageUnlockOutcome('not_for_sale', $image->id);
            }

            if ($expectedPrice !== null && $expectedPrice !== $image->price_coins) {
                return new ProfileImageUnlockOutcome('price_changed', $image->id, $image->price_coins);
            }

            $amount = number_format($image->price_coins, 2, '.', '');

            try {
                $split = $this->wallet->debitForPurchase(
                    $user,
                    $amount,
                    'profile_image_unlock',
                    "profile_image_unlock:{$image->id}:{$user->id}",
                    $image,
                    'Unlocked a profile picture',
                );
            } catch (InsufficientWalletBalanceException) {
                return new ProfileImageUnlockOutcome('insufficient_balance', $image->id, $image->price_coins, '0.00', $wallet->fresh()->totalBalance());
            }

            try {
                ProfileImageUnlock::create([
                    'user_id' => $user->id,
                    'profile_image_id' => $image->id,
                    'price_paid' => $image->price_coins,
                    'wallet_ledger_entry_id' => $split['entries'][0]->id ?? null,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Lost a race the wallet lock should have prevented; the ledger key kept the charge single.
                return new ProfileImageUnlockOutcome('already_unlocked', $image->id);
            }

            return new ProfileImageUnlockOutcome('success', $image->id, $image->price_coins, $amount);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(ProfileImage $image, User $user, bool $owned): array
    {
        $paid = ! $image->isFree();

        return [
            'id' => $image->id,
            'image_url' => $image->imageAsset?->publicUrl(),
            'price_coins' => $paid ? $image->price_coins : null,
            'paid' => $paid,
            'unlocked' => ! $paid || $owned,
            'selected' => $user->avatar_asset_id !== null && $user->avatar_asset_id === $image->image_asset_id,
        ];
    }
}
