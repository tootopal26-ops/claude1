<?php

namespace App\Livewire\Admin;

use App\Domain\Profile\ProfileImageService;
use App\Models\ProfileImage;
use App\Support\Portal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class ProfileImageForm extends Component
{
    use WithFileUploads;

    public ?ProfileImage $image = null;

    public int $priceCoins = 0;

    public bool $isActive = true;

    public int $displayOrder = 1;

    /** Only used while creating — the picture itself is never replaced afterwards (see ProfileImageService). */
    public ?TemporaryUploadedFile $file = null;

    public function mount(?ProfileImage $image = null): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('profile_images.manage'), 403);

        $this->image = $image;

        if ($image !== null) {
            $this->priceCoins = $image->price_coins;
            $this->isActive = $image->is_active;
            $this->displayOrder = max(1, $image->display_order);
        } else {
            $this->displayOrder = (int) ProfileImage::query()->max('display_order') + 1;
        }
    }

    public function save(ProfileImageService $images)
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($staff->hasPermission('profile_images.manage'), 403);

        $rules = [
            'priceCoins' => ['required', 'integer', 'min:0', 'max:1000000'],
            'isActive' => ['boolean'],
            'displayOrder' => ['required', 'integer', 'min:1', 'max:9999'],
        ];

        if ($this->image === null) {
            $rules['file'] = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
        }

        $this->validate($rules, attributes: ['priceCoins' => 'price', 'isActive' => 'status', 'displayOrder' => 'display order', 'file' => 'picture']);

        $data = ['price_coins' => $this->priceCoins, 'is_active' => $this->isActive, 'display_order' => $this->displayOrder];

        if ($this->image === null) {
            try {
                $images->create($data, $this->file, $staff);
            } catch (ValidationException $exception) {
                // AvatarImageProcessor reports under its own field name; surface it on "file" instead.
                $this->addError('file', collect($exception->errors())->flatten()->first());

                return;
            }
        } else {
            $images->update($this->image, $data, $staff);
        }

        session()->flash('status', 'Picture saved.');

        return $this->redirectRoute(Portal::routeName('profile-images.index'), navigate: false);
    }

    public function render()
    {
        $previewUrl = null;

        if ($this->file) {
            try {
                $previewUrl = $this->file->temporaryUrl();
            } catch (\Throwable) {
                $previewUrl = null;
            }
        }

        return view('livewire.admin.profile-image-form', [
            'previewUrl' => $previewUrl,
            'currentUrl' => $this->image?->imageAsset?->publicUrl(),
        ]);
    }
}
