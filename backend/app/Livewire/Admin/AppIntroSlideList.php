<?php

namespace App\Livewire\Admin;

use App\Domain\Onboarding\AppIntroSlideService;
use App\Models\AppIntroSlide;
use App\Models\StaffUser;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class AppIntroSlideList extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->actor();
    }

    public function toggle(int $slideId, AppIntroSlideService $slides): void
    {
        $slide = $this->find($slideId);
        $slides->setActive($slide, ! $slide->is_active, $this->actor());

        session()->flash('status', 'The slide is now '.($slide->is_active ? 'visible in the app.' : 'hidden from the app.'));
    }

    public function moveUp(int $slideId, AppIntroSlideService $slides): void
    {
        $slides->move($this->find($slideId), -1, $this->actor());
    }

    public function moveDown(int $slideId, AppIntroSlideService $slides): void
    {
        $slides->move($this->find($slideId), 1, $this->actor());
    }

    public function delete(int $slideId, AppIntroSlideService $slides): void
    {
        $slides->delete($this->find($slideId), $this->actor());

        session()->flash('status', 'The slide was deleted.');
    }

    private function find(int $slideId): AppIntroSlide
    {
        return AppIntroSlide::query()->findOrFail($slideId);
    }

    private function actor(): StaffUser
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($staff->hasPermission('app_intro.manage'), 403);

        return $staff;
    }

    public function render()
    {
        $this->actor();

        return view('livewire.admin.app-intro-slide-list', [
            'slides' => AppIntroSlide::query()->with('thumbnailAsset')->orderBy('display_order')->orderBy('id')->paginate(10),
        ]);
    }
}
