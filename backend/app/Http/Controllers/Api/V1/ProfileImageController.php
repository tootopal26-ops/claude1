<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Profile\ProfileImageService;
use App\Domain\Wallet\WalletService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UnlockProfileImageRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\WalletResource;
use App\Models\ProfileImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProfileImageController extends Controller
{
    /**
     * Every offered profile picture with this player's view of it: price (null once
     * free), whether they can use it, and whether it is their avatar right now.
     */
    public function index(Request $request, ProfileImageService $images): JsonResponse
    {
        return response()->json(['data' => $images->catalogFor($request->user())]);
    }

    /**
     * Sets an already-free-or-owned gallery picture as the signed-in player's avatar. The
     * response carries the fresh user the same way /profile/avatar does, so the app can show
     * it without a second request.
     */
    public function select(Request $request, ProfileImage $image, ProfileImageService $images): JsonResponse
    {
        try {
            $user = $images->select($request->user(), $image);
        } catch (ValidationException $exception) {
            return response()->json(['message' => collect($exception->errors())->flatten()->first()], 422);
        }

        return response()->json(['data' => new UserResource($user)]);
    }

    public function unlock(UnlockProfileImageRequest $request, ProfileImage $image, ProfileImageService $images, WalletService $wallet): JsonResponse
    {
        $user = $request->user();
        $outcome = $images->unlock($user, $image, (int) $request->validated('expected_price'));

        if ($outcome->succeeded()) {
            return response()->json([
                'message' => $outcome->message(),
                'data' => [
                    'image' => $images->statusFor($user, $image),
                    'charged' => $outcome->charged,
                    'already_unlocked' => $outcome->result === 'already_unlocked',
                    'balance' => new WalletResource($wallet->getOrCreateWallet($user)->fresh()),
                ],
            ]);
        }

        $body = ['message' => $outcome->message(), 'error' => $outcome->result];

        if ($outcome->result === 'price_changed') {
            $body['price'] = $outcome->price;
        }

        if ($outcome->result === 'insufficient_balance') {
            $body['required'] = number_format($outcome->price, 2, '.', '');
            $body['available'] = $outcome->available;
        }

        return response()->json($body, match ($outcome->result) {
            'unknown_image' => 404,
            'ineligible' => 403,
            'price_changed', 'not_for_sale' => 409,
            default => 422,
        });
    }
}
