<?php

namespace App\Livewire\Admin;

use App\Domain\Profile\ProfileImageService;
use App\Models\ProfileImage;
use App\Models\StaffUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class ProfileImageList extends Component
{
    use WithPagination;

    public ?string $deleteError = null;

    public function mount(): void
    {
        $this->actor();
    }

    public function toggle(int $imageId, ProfileImageService $images): void
    {
        $image = $this->find($imageId);
        $images->setActive($image, ! $image->is_active, $this->actor());

        session()->flash('status', 'The picture is now '.($image->is_active ? 'offered in the app.' : 'hidden from the app.'));
    }

    public function moveUp(int $imageId, ProfileImageService $images): void
    {
        $images->move($this->find($imageId), -1, $this->actor());
    }

    public function moveDown(int $imageId, ProfileImageService $images): void
    {
        $images->move($this->find($imageId), 1, $this->actor());
    }

    public function delete(int $imageId, ProfileImageService $images): void
    {
        $this->deleteError = null;

        try {
            $images->delete($this->find($imageId), $this->actor());
        } catch (ValidationException $exception) {
            $this->deleteError = collect($exception->errors())->flatten()->first();

            return;
        }

        session()->flash('status', 'The picture was deleted.');
    }

    private function find(int $imageId): ProfileImage
    {
        return ProfileImage::query()->findOrFail($imageId);
    }

    private function actor(): StaffUser
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($staff->hasPermission('profile_images.manage'), 403);

        return $staff;
    }

    public function render()
    {
        $this->actor();

        return view('livewire.admin.profile-image-list', [
            'images' => ProfileImage::query()->withCount('unlocks')->with('imageAsset')->orderBy('display_order')->orderBy('id')->paginate(12),
        ]);
    }
}
