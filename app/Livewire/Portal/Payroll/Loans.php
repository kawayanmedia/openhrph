<?php

namespace App\Livewire\Portal\Payroll;

use App\Models\EmployeeLoan;
use Livewire\Component;

class Loans extends Component
{
    public string $title = 'My Loans';

    public $employee;

    public $loans;

    public $activeLoans;

    public $totalBalance;

    public function mount(): void
    {
        $this->employee = portal_user()?->employee;

        abort_unless($this->employee !== null, 403);

        $this->load();
    }

    protected function load(): void
    {
        $this->loans = EmployeeLoan::query()
            ->with('loan')
            ->where('employee_id', $this->employee->getKey())
            ->orderByDesc('is_active')
            ->orderByDesc('approved_date')
            ->get();

        $this->activeLoans = $this->loans->where('is_active', true)->values();
        $this->totalBalance = $this->activeLoans->sum(fn (EmployeeLoan $loan): float => (float) $loan->balance);
    }

    public function render()
    {
        return view('livewire.portal.payroll.loans')
            ->title($this->title)
            ->layout('layouts.portal');
    }
}
