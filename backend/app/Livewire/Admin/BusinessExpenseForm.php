<?php

namespace App\Livewire\Admin;

use App\Models\BusinessExpense;
use App\Support\Portal;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class BusinessExpenseForm extends Component
{
    public ?BusinessExpense $expense = null;

    public string $expenseDate = '';

    public string $title = '';

    public string $amount = '';

    public string $category = '';

    public string $notes = '';

    public function mount(?BusinessExpense $expense = null): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('reports.manage'), 403);

        $this->expense = $expense;

        if ($expense !== null) {
            $this->expenseDate = $expense->expense_date->toDateString();
            $this->title = $expense->title;
            $this->amount = (string) $expense->amount;
            $this->category = (string) $expense->category;
            $this->notes = (string) $expense->notes;
        } else {
            $this->expenseDate = now()->toDateString();
        }
    }

    public function save(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('reports.manage'), 403);

        $this->validate([
            'expenseDate' => ['required', 'date'],
            'title' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'category' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], attributes: ['expenseDate' => 'date incurred']);

        $data = [
            'expense_date' => $this->expenseDate,
            'title' => trim($this->title),
            'amount' => bcadd($this->amount, '0', 2),
            'category' => trim($this->category) ?: null,
            'notes' => trim($this->notes) ?: null,
        ];

        if ($this->expense === null) {
            $data['recorded_by_staff_id'] = Auth::guard('staff')->id();
            BusinessExpense::create($data);
        } else {
            $this->expense->update($data);
        }

        session()->flash('status', 'The expense record was saved.');

        $this->redirectRoute(Portal::routeName('business-expenses.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.admin.business-expense-form');
    }
}
