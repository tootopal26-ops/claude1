<?php

namespace App\Http\Resources;

use App\Models\AppIntroSlide;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AppIntroSlide */
class AppIntroSlideResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'image_url' => $this->imageAsset?->publicUrl(),
            'display_order' => $this->display_order,
        ];
    }
}
