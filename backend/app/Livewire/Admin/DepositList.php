<?php

namespace App\Livewire\Admin;

use App\Domain\Reports\ProfitAndLossService;
use App\Models\DepositOrder;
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
class DepositList extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public string $providerFilter = '';

    /** Order ID, UTR, gateway transaction ID, or the player's username/mobile/email. */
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
        $this->providerFilter = '';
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

        return DepositOrder::query()
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->providerFilter !== '', fn ($query) => $query->where('provider', $this->providerFilter))
            ->when($this->from, fn ($query) => $query->where('paid_at', '>=', Carbon::parse($this->from)))
            ->when($this->to, fn ($query) => $query->where('paid_at', '<=', Carbon::parse($this->to)))
            ->when($term !== '', function ($query) use ($term, $normalizedMobile) {
                $query->where(fn ($q) => $q
                    ->where('our_order_id', 'like', "%{$term}%")
                    ->orWhere('utr', 'like', "%{$term}%")
                    ->orWhere('gateway_txn_id', 'like', "%{$term}%")
                    ->orWhereHas('user', fn (Builder $u) => $this->matchPlayer($u, $term, $normalizedMobile)));
            })
            ->orderByDesc('created_at');
    }

    public function exportCsv(ProfitAndLossService $reports): StreamedResponse
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('payments.view'), 403);

        $rows = $this->filteredQuery()->with('user')->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Username', 'User ID', 'Mobile Number', 'Amount', 'Gateway', 'Gateway Transaction ID', 'UTR', 'Status', 'Requested At', 'Paid At']);

            foreach ($rows as $deposit) {
                fputcsv($handle, [
                    $deposit->user->username,
                    $deposit->user_id,
                    $deposit->user->mobile,
                    $deposit->amount,
                    $deposit->provider,
                    $deposit->gateway_txn_id,
                    $deposit->utr,
                    $deposit->status,
                    $deposit->created_at->format('Y-m-d H:i:s'),
                    $deposit->paid_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, 'deposits-'.now()->format('Y-m-d-His').'.csv');
    }

    public function render(ProfitAndLossService $reports)
    {
        $deposits = $this->filteredQuery()->with('user')->paginate(20);

        $stats = $reports->summary(
            $this->from ? Carbon::parse($this->from) : null,
            $this->to ? Carbon::parse($this->to) : null,
        )['deposits'];

        $providers = DepositOrder::query()->distinct()->orderBy('provider')->pluck('provider');

        return view('livewire.admin.deposit-list', compact('deposits', 'stats', 'providers'));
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
