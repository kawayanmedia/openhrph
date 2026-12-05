<?php

namespace App\Livewire\Portal\Payroll;

use App\Models\EmployeePayrollYtd;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use Livewire\Component;

class Payslips extends Component
{
    public string $title = 'My Payslips';

    public $employee;

    public $payslips;

    public $latest;

    public $ytd;

    public function mount(): void
    {
        $this->employee = portal_user()?->employee;

        abort_unless($this->employee !== null, 403);

        $this->load();
    }

    protected function load(): void
    {
        $this->payslips = PayrollDetail::query()
            ->with('payroll')
            ->where('employee_id', $this->employee->getKey())
            ->whereHas('payroll', fn ($query) => $query->whereIn('status', [
                Payroll::STATUS_APPROVED,
                Payroll::STATUS_CLOSED,
            ]))
            ->get()
            ->sortByDesc(fn (PayrollDetail $detail): int => (int) ($detail->payroll?->payroll_date?->timestamp ?? 0))
            ->values();

        $this->latest = $this->payslips->first();

        $this->ytd = EmployeePayrollYtd::query()
            ->where('company_id', $this->employee->company_id)
            ->where('employee_id', $this->employee->getKey())
            ->where('year', now()->year)
            ->first();
    }

    public function render()
    {
        return view('livewire.portal.payroll.payslips')
            ->title($this->title)
            ->layout('layouts.portal');
    }
}
