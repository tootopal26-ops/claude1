<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\StaffUser;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin-facing oversight of every Customer Support staff member's wallet and
 * notification activity — distinct from a Customer Support account's own
 * dashboard (CustomerSupportDashboard), which only shows that one account's
 * own history. Reads the same customer_support.* audit trail that drives
 * this role's salary rules.
 */
#[Layout('components.layouts.admin')]
class CustomerSupportActivity extends Component
{
    use WithPagination;

    public const array ACTIONS = [
        'customer_support.coins_added',
        'customer_support.coins_deducted',
        'customer_support.coins_rejected',
        'customer_support.notification_sent',
    ];

    public string $staffUserId = '';

    public string $userSearch = '';

    public string $action = '';

    public string $status = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function mount(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('customer_support_activity.view'), 403);
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    /**
     * @return Builder<AuditLog>
     */
    private function filteredQuery(): Builder
    {
        $matchingUserIds = $this->userSearch !== ''
            ? User::where('username', 'like', "%{$this->userSearch}%")->pluck('id')
            : null;

        return AuditLog::query()
            ->with(['actor', 'subject'])
            ->where('actor_type', (new StaffUser)->getMorphClass())
            ->whereIn('action', self::ACTIONS)
            ->when($this->staffUserId !== '', fn ($query) => $query->where('actor_id', $this->staffUserId))
            ->when($matchingUserIds !== null, fn ($query) => $query->where('subject_type', (new User)->getMorphClass())->whereIn('subject_id', $matchingUserIds))
            ->when($this->action !== '', fn ($query) => $query->where('action', $this->action))
            ->when($this->status !== '', fn ($query) => $query->where('metadata->status', $this->status))
            ->when($this->dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->dateTo))
            ->orderByDesc('id');
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('customer_support_activity.view'), 403);

        $rows = $this->filteredQuery()->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['When', 'Staff Member', 'Action', 'Target User', 'Amount', 'Status', 'Failure Reason']);

            foreach ($rows as $log) {
                fputcsv($handle, [
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->actor?->display_name ?? '—',
                    $log->action,
                    $log->subject instanceof User ? $log->subject->username : ($log->metadata['recipient_count'] ?? 0).' recipient(s)',
                    $log->metadata['amount'] ?? '',
                    $log->metadata['status'] ?? 'success',
                    $log->metadata['failure_reason'] ?? '',
                ]);
            }

            fclose($handle);
        }, 'customer-support-activity-'.now()->format('Y-m-d-His').'.csv');
    }

    public function render()
    {
        $logs = $this->filteredQuery()->paginate(25);

        $staffMembers = StaffUser::query()
            ->where('role', RolePermissions::CUSTOMER_SUPPORT)
            ->orderBy('display_name')
            ->get();

        return view('livewire.admin.customer-support-activity', compact('logs', 'staffMembers'));
    }
}
