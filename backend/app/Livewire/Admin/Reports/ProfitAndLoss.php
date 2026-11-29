<?php

namespace App\Livewire\Admin\Reports;

use App\Domain\Reports\ProfitAndLossService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin > Users & Finance > Profit & Loss. A read-only report over existing deposit,
 * withdrawal and tournament records — see ProfitAndLossService for every formula.
 */
#[Layout('components.layouts.admin')]
class ProfitAndLoss extends Component
{
    use WithPagination;

    #[Url]
    public string $range = 'last_30_days';

    #[Url]
    public string $customFrom = '';

    #[Url]
    public string $customTo = '';

    #[Url]
    public string $granularity = 'daily';

    public ?string $rangeError = null;

    public function updatingRange(): void
    {
        $this->resetPage('tournaments');
    }

    public function applyCustomRange(): void
    {
        $this->rangeError = null;

        if ($this->customFrom === '' || $this->customTo === '') {
            $this->rangeError = 'Choose both a start and an end date.';

            return;
        }

        if ($this->customFrom > $this->customTo) {
            $this->rangeError = 'The start date must be on or before the end date.';

            return;
        }

        $this->resetPage('tournaments');
    }

    public function render(ProfitAndLossService $reports)
    {
        try {
            [$start, $end] = $reports->resolveRange($this->range, $this->customFrom ?: null, $this->customTo ?: null);
        } catch (\Throwable) {
            $this->rangeError = 'That date range is invalid.';
            [$start, $end] = $reports->resolveRange('last_30_days', null, null);
        }

        $summary = $reports->summary($start, $end);
        $chart = $reports->chartSeries($start, $end);
        $tournaments = $reports->tournamentBreakdown($start, $end, 15, 'tournaments');

        return view('livewire.admin.reports.profit-and-loss', [
            'summary' => $summary,
            'chart' => $chart,
            'tournaments' => $tournaments,
            'ranges' => ProfitAndLossService::RANGES,
        ]);
    }
}
