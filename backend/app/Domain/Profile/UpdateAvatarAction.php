<?php

namespace App\Domain\Profile;

use App\Domain\Media\AvatarImageProcessor;
use App\Domain\Storage\StorageService;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Replaces a player's own profile picture: re-encodes the upload to the app's fixed square
 * WebP (see AvatarImageProcessor, which also enforces the 1 MB cap on that output), stores it,
 * points the user at it, and only then removes whichever asset it replaces — never the other
 * way around, so a player is never left with no avatar at all if something here fails midway.
 */
class UpdateAvatarAction
{
    public function __construct(
        private readonly AvatarImageProcessor $processor,
        private readonly StorageService $storage,
    ) {}

    /**
     * @throws ValidationException
     */
    public function execute(User $user, UploadedFile $file): User
    {
        $processed = $this->processor->process($file);

        $asset = $this->storage->storeContents(
            $processed['bytes'],
            $processed['mime'],
            'avatars',
            $file->getClientOriginalName(),
            $user,
        );

        $previous = $user->avatarAsset;

        try {
            DB::transaction(function () use ($user, $asset) {
                $user->avatar_asset_id = $asset->id;
                $user->save();

                AuditLog::record('profile.avatar_updated', $user, $user, ['storage_asset_id' => $asset->id]);
            });
        } catch (\Throwable $e) {
            $this->storage->delete($asset);

            throw $e;
        }

        if ($previous !== null) {
            $this->storage->delete($previous);
        }

        return $user->refresh();
    }

    /**
     * Removes a player's profile picture, back to the app's default avatar. A no-op if they
     * have none.
     */
    public function remove(User $user): User
    {
        $previous = $user->avatarAsset;

        if ($previous === null) {
            return $user;
        }

        $user->avatar_asset_id = null;
        $user->save();

        $this->storage->delete($previous);

        AuditLog::record('profile.avatar_removed', $user, $user, ['storage_asset_id' => $previous->id]);

        return $user->refresh();
    }
}
