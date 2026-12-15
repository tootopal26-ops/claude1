<?php

namespace App\Livewire\Admin;

use App\Models\BusinessExpense;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin > Users & Finance > Business Expenses — the only place real operating costs are
 * recorded. ProfitAndLossService subtracts exactly what's listed here; nothing else does.
 */
#[Layout('components.layouts.admin')]
class BusinessExpenseList extends Component
{
    use WithPagination;

    public function delete(int $expenseId): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('reports.manage'), 403);

        BusinessExpense::findOrFail($expenseId)->delete();

        session()->flash('status', 'The expense record was deleted.');
    }

    public function render()
    {
        return view('livewire.admin.business-expense-list', [
            'expenses' => BusinessExpense::with('recordedByStaff')->orderByDesc('expense_date')->paginate(20),
            'totalRecorded' => BusinessExpense::count(),
        ]);
    }
}
