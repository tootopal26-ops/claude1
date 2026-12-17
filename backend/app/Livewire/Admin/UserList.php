<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\MobileNumber;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class UserList extends Component
{
    use WithPagination;

    public const array FILTERS = [
        'all', 'banned', 'active', 'recent', 'high_deposit', 'high_withdrawal',
        'with_deposits', 'without_deposits', 'with_withdrawals', 'high_referral',
    ];

    /** A player is "recently registered" within this many days of signing up. */
    public const int RECENT_DAYS = 7;

    /** A player has a "high" referral count at or above this many successful referrals. */
    public const int HIGH_REFERRAL_COUNT = 5;

    /** Username, email, mobile number, or user ID. Bound to the query string so the header search box can link straight here. */
    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'filter')]
    public string $filter = 'all';

    #[Url(as: 'from')]
    public string $dateFrom = '';

    #[Url(as: 'to')]
    public string $dateTo = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);
        // Only when the term, once stripped of "+91"/spaces/punctuation, is a
        // complete 10-digit number — so a search for ordinary digits that
        // isn't a full phone number doesn't trigger extra, surprising matches.
        $normalizedMobile = MobileNumber::isValid($term) ? MobileNumber::normalize($term) : null;
        $threshold = (string) config('minimax.wallet_risk_alert_threshold');

        $users = User::query()
            ->with(['wallet', 'avatarAsset'])
            ->when($term !== '', function ($query) use ($term, $normalizedMobile) {
                $query->where(function ($q) use ($term, $normalizedMobile) {
                    $q->where('username', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('mobile', 'like', "%{$term}%");

                    if ($normalizedMobile !== null) {
                        $q->orWhere('mobile', 'like', "%{$normalizedMobile}%");
                    }

                    if (ctype_digit($term)) {
                        $q->orWhere('id', (int) $term);
                    }
                });
            })
            ->when($this->dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->dateTo))
            ->tap(function ($query) use ($threshold) {
                match ($this->filter) {
                    'banned' => $query->where('is_banned', true),
                    'active' => $query->where('is_banned', false),
                    'recent' => $query->where('created_at', '>=', now()->subDays(self::RECENT_DAYS)),
                    'high_deposit' => $query->whereHas('wallet', fn ($w) => $w->where('deposit_balance', '>=', $threshold)),
                    'high_withdrawal' => $query->whereHas('wallet', fn ($w) => $w->where('eligible_winnings_balance', '>=', $threshold)),
                    'with_deposits' => $query->whereHas('depositOrders', fn ($d) => $d->where('status', 'success')),
                    'without_deposits' => $query->whereDoesntHave('depositOrders', fn ($d) => $d->where('status', 'success')),
                    'with_withdrawals' => $query->whereHas('withdrawalRequests'),
                    'high_referral' => $query->has('referralsMade', '>=', self::HIGH_REFERRAL_COUNT),
                    default => null,
                };
            })
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('livewire.admin.user-list', compact('users'));
    }
}
