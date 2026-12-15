<?php

namespace App\Livewire\Admin;

use App\Domain\Media\ImageVariantProcessor;
use App\Domain\Onboarding\AppIntroSlideService;
use App\Models\AppIntroSlide;
use App\Support\Portal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class AppIntroSlideForm extends Component
{
    use WithFileUploads;

    public ?AppIntroSlide $slide = null;

    public string $title = '';

    public string $subtitle = '';

    public bool $isActive = true;

    public int $displayOrder = 1;

    public int $focalX = 50;

    public int $focalY = 50;

    public ?TemporaryUploadedFile $image = null;

    public function mount(?AppIntroSlide $slide = null): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('app_intro.manage'), 403);

        $this->slide = $slide;

        if ($slide !== null) {
            $this->title = $slide->title;
            $this->subtitle = (string) $slide->subtitle;
            $this->isActive = $slide->is_active;
            $this->displayOrder = max(1, $slide->display_order);
            $this->focalX = $slide->focal_x;
            $this->focalY = $slide->focal_y;
        } else {
            $this->displayOrder = (int) AppIntroSlide::query()->max('display_order') + 1;
        }
    }

    public function updatedImage(ImageVariantProcessor $processor): void
    {
        try {
            $this->validateOnly('image', $this->imageRules());
            $processor->inspect($this->image, $this->focalX, $this->focalY);
        } catch (ValidationException $e) {
            $this->image = null;

            throw $e;
        }
    }

    public function save(AppIntroSlideService $slides)
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($staff->hasPermission('app_intro.manage'), 403);

        $this->validate([
            'title' => ['required', 'string', 'max:80'],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'isActive' => ['boolean'],
            'displayOrder' => ['required', 'integer', 'min:1', 'max:9999'],
            'focalX' => ['required', 'integer', 'between:0,100'],
            'focalY' => ['required', 'integer', 'between:0,100'],
            ...$this->imageRules(),
        ], attributes: ['displayOrder' => 'display order', 'isActive' => 'status']);

        $slides->save($this->slide, [
            'title' => trim($this->title),
            'subtitle' => trim($this->subtitle) ?: null,
            'is_active' => $this->isActive,
            'display_order' => $this->displayOrder,
            'focal_x' => $this->focalX,
            'focal_y' => $this->focalY,
        ], $this->image, $staff);

        session()->flash('status', 'Slide saved.');

        return $this->redirectRoute(Portal::routeName('app-intro.index'), navigate: false);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function imageRules(): array
    {
        return [
            'image' => [$this->slide?->image_asset_id ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function render()
    {
        $previewUrl = null;

        if ($this->image) {
            try {
                $previewUrl = $this->image->temporaryUrl();
            } catch (\Throwable) {
                $previewUrl = null;
            }
        }

        return view('livewire.admin.app-intro-slide-form', [
            'previewUrl' => $previewUrl,
            'currentUrl' => $this->slide?->thumbnailAsset?->publicUrl(),
        ]);
    }
}
