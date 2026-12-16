<?php

namespace App\Livewire\Admin;

use App\Domain\Reports\ProfitAndLossService;
use App\Models\WithdrawalRequest;
use App\Support\MobileNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    /**
     * The same filtered query the table uses, without pagination — shared by the row list and
     * the CSV export so the two can never disagree about what "the current view" contains.
     */
    private function filteredQuery(): Builder
    {
        $term = trim($this->search);
        $normalizedMobile = MobileNumber::isValid($term) ? MobileNumber::normalize($term) : null;

        return WithdrawalRequest::query()
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->from, fn ($query) => $query->where('settled_at', '>=', Carbon::parse($this->from)))
            ->when($this->to, fn ($query) => $query->where('settled_at', '<=', Carbon::parse($this->to)))
            ->when($term !== '', function ($query) use ($term, $normalizedMobile) {
                $query->where(fn ($q) => $q
                    ->where('upi_id', 'like', "%{$term}%")
                    ->orWhere('settlement_reference', 'like', "%{$term}%")
                    ->orWhereHas('user', fn (Builder $u) => $this->matchPlayer($u, $term, $normalizedMobile)));
            })
            ->orderByDesc('created_at');
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('withdrawals.manage'), 403);

        $rows = $this->filteredQuery()->with('user')->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Username', 'User ID', 'Amount', 'UPI ID', 'Payout Reference', 'Status', 'Requested At', 'Paid At']);

            foreach ($rows as $withdrawal) {
                fputcsv($handle, [
                    $withdrawal->user->username,
                    $withdrawal->user_id,
                    $withdrawal->amount,
                    $withdrawal->upi_id,
                    $withdrawal->settlement_reference,
                    $withdrawal->status,
                    $withdrawal->created_at->format('Y-m-d H:i:s'),
                    $withdrawal->settled_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, 'withdrawals-'.now()->format('Y-m-d-His').'.csv');
    }

    public function render(ProfitAndLossService $reports)
    {
        $withdrawals = $this->filteredQuery()->with(['user', 'reviewedByStaff', 'settledByStaff'])->paginate(20);

        $stats = $reports->summary(
            $this->from ? Carbon::parse($this->from) : null,
            $this->to ? Carbon::parse($this->to) : null,
        )['withdrawals'];

        return view('livewire.admin.withdrawal-list', compact('withdrawals', 'stats'));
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
