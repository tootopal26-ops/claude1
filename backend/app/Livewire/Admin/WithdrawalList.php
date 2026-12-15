<?php

namespace App\Livewire\Admin;

use App\Models\WithdrawalRequest;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class WithdrawalList extends Component
{
    public string $statusFilter = '';

    /**
     * Full ISO instants (not bare dates) so a link from the Dashboard's Asia/Kolkata-bounded
     * date filter lands here with the exact same window, not an approximation re-derived from
     * a date string.
     */
    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    public function render()
    {
        $withdrawals = WithdrawalRequest::query()
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->from, fn ($query) => $query->where('settled_at', '>=', Carbon::parse($this->from)))
            ->when($this->to, fn ($query) => $query->where('settled_at', '<=', Carbon::parse($this->to)))
            ->with('user')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('livewire.admin.withdrawal-list', compact('withdrawals'));
    }
}
