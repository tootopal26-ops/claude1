<?php

namespace App\Livewire\Admin;

use App\Domain\Leaderboard\LeaderboardBannerService;
use App\Models\LeaderboardBanner;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class LeaderboardBannerList extends Component
{
    use WithPagination;

    /** leaderboard | home — fixed by the route the page was opened from. */
    #[Locked]
    public string $placement = 'leaderboard';

    /** Which leaderboard carousel this page shows; unused (and locked null) for the home placement. */
    #[Url(as: 'period')]
    public string $period = 'daily';

    /** The Home banner routes pass `placement: home` as a route default. */
    public function mount(string $placement = 'leaderboard'): void
    {
        abort_unless(in_array($placement, LeaderboardBanner::PLACEMENTS, true), 404);

        $this->placement = $placement;

        if ($placement !== 'leaderboard' || ! in_array($this->period, LeaderboardBanner::PERIODS, true)) {
            $this->period = $placement === 'leaderboard' ? 'daily' : '';
        }

        $this->actor();
    }

    public function toggle(int $bannerId, LeaderboardBannerService $banners): void
    {
        $banner = $this->find($bannerId);
        $banners->setActive($banner, ! $banner->is_active, $this->actor());

        session()->flash('status', 'The banner is now '.($banner->is_active ? 'visible in the app.' : 'hidden from the app.'));
    }

    public function moveUp(int $bannerId, LeaderboardBannerService $banners): void
    {
        $banners->move($this->find($bannerId), -1, $this->actor());
    }

    public function moveDown(int $bannerId, LeaderboardBannerService $banners): void
    {
        $banners->move($this->find($bannerId), 1, $this->actor());
    }

    public function delete(int $bannerId, LeaderboardBannerService $banners): void
    {
        $banners->delete($this->find($bannerId), $this->actor());

        session()->flash('status', 'The banner was deleted.');
    }

    private function find(int $bannerId): LeaderboardBanner
    {
        return LeaderboardBanner::query()->placement($this->placement)->period($this->periodValue())->findOrFail($bannerId);
    }

    /** The home placement has no period; null, not an empty string, is what the column (and the model scope) expect. */
    private function periodValue(): ?string
    {
        return $this->placement === 'leaderboard' ? $this->period : null;
    }

    private function actor()
    {
        $staff = Auth::guard('staff')->user();
        abort_unless($staff->hasPermission(self::permissionFor($this->placement)), 403);

        return $staff;
    }

    /** Home banners are home-screen content (with the game cards); leaderboard banners belong to the leaderboard. */
    public static function permissionFor(string $placement): string
    {
        return $placement === 'home' ? 'games.manage' : 'leaderboards.manage';
    }

    public function render()
    {
        $this->actor();

        return view('livewire.admin.leaderboard-banner-list', [
            'banners' => LeaderboardBanner::query()->placement($this->placement)->period($this->periodValue())->with('thumbnailAsset')->orderBy('display_order')->orderBy('id')->paginate(10),
        ]);
    }
}
