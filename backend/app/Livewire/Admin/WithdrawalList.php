<?php

namespace App\Livewire\Admin;

use App\Models\WithdrawalRequest;
use App\Support\MobileNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class WithdrawalList extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    /** UPI ID, settlement reference, or the player's username/mobile/email. */
    #[Url(as: 'q')]
    public string $search = '';

    /**
     * Full ISO instants (not bare dates) so a link from the Dashboard's Asia/Kolkata-bounded
     * date filter lands here with the exact same window, not an approximation re-derived from
     * a date string.
     */
    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    public function updating(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->statusFilter = '';
        $this->search = '';
    }

    public function render()
    {
        $term = trim($this->search);
        $normalizedMobile = MobileNumber::isValid($term) ? MobileNumber::normalize($term) : null;

        $withdrawals = WithdrawalRequest::query()
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->from, fn ($query) => $query->where('settled_at', '>=', Carbon::parse($this->from)))
            ->when($this->to, fn ($query) => $query->where('settled_at', '<=', Carbon::parse($this->to)))
            ->when($term !== '', function ($query) use ($term, $normalizedMobile) {
                $query->where(fn ($q) => $q
                    ->where('upi_id', 'like', "%{$term}%")
                    ->orWhere('settlement_reference', 'like', "%{$term}%")
                    ->orWhereHas('user', fn (Builder $u) => $this->matchPlayer($u, $term, $normalizedMobile)));
            })
            ->with(['user', 'reviewedByStaff', 'settledByStaff'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('livewire.admin.withdrawal-list', compact('withdrawals'));
    }

    private function matchPlayer(Builder $query, string $term, ?string $normalizedMobile): void
    {
        $query->where('username', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhere('mobile', 'like', "%{$term}%");

        if ($normalizedMobile !== null) {
            $query->orWhere('mobile', 'like', "%{$normalizedMobile}%");
        }
    }
}
