<?php

namespace App\Livewire\Portal;

use App\Models\Announcement;
use App\Models\EmployeePayrollYtd;
use App\Models\EmploymentCertificateRequest;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Dashboard extends Component
{
    public $title = 'Dashboard';

    public $announcements = [];

    public $employee;

    public $showViewAll = true;

    public $latestPayslip;

    public $ytd;

    public $activeLoanCount = 0;

    public $loanBalance = 0.0;

    public $pendingCertificateRequests = 0;

    public $unreadNotifications = 0;

    public function mount()
    {
        $this->announcements = Announcement::latest()->limit(3)->get();

        $this->employee = Auth::user()->employee;

        if ($this->employee === null) {
            return;
        }

        $this->latestPayslip = PayrollDetail::query()
            ->with('payroll')
            ->where('employee_id', $this->employee->getKey())
            ->whereHas('payroll', fn ($query) => $query->whereIn('status', [
                Payroll::STATUS_APPROVED,
                Payroll::STATUS_CLOSED,
            ]))
            ->get()
            ->sortByDesc(fn (PayrollDetail $detail): int => (int) ($detail->payroll?->payroll_date?->timestamp ?? 0))
            ->first();

        $this->ytd = EmployeePayrollYtd::query()
            ->where('company_id', $this->employee->company_id)
            ->where('employee_id', $this->employee->getKey())
            ->where('year', now()->year)
            ->first();

        $activeLoans = $this->employee->activeLoans()->get();
        $this->activeLoanCount = $activeLoans->count();
        $this->loanBalance = (float) $activeLoans->sum(fn ($loan): float => (float) $loan->balance);

        $this->pendingCertificateRequests = EmploymentCertificateRequest::query()
            ->where('employee_id', $this->employee->getKey())
            ->pending()
            ->count();

        $this->unreadNotifications = Auth::user()->unreadNotifications()->count();
    }

    public function viewAll()
    {
        $this->announcements = Announcement::latest()->get();

        $this->showViewAll = false;
    }

    public function render()
    {
        return view('livewire.portal.dashboard')
            ->title($this->title)->layout('layouts.portal');
    }
}
