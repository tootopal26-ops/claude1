<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppIntroSlideResource;
use App\Models\AppIntroSlide;
use Illuminate\Http\JsonResponse;

class AppIntroController extends Controller
{
    /**
     * Public: the onboarding carousel, so the app can show it before a
     * player has even registered.
     */
    public function index(): JsonResponse
    {
        $slides = AppIntroSlide::query()->visibleInApp()->with(['imageAsset'])->get();

        return response()->json([
            'data' => AppIntroSlideResource::collection($slides),
        ]);
    }
}
