<?php

namespace App\Livewire\Portal\Payroll;

use App\Jurisdictions\Philippines\Statutory\Gsis\GsisSchedule;
use App\Jurisdictions\Philippines\Statutory\Schemes\SchemeResolver;
use App\Models\EmployeePayrollYtd;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Sectors\SectorManager;
use Illuminate\Support\Collection;
use Livewire\Component;

class Contributions extends Component
{
    public string $title = 'My Statutory Contributions';

    public $employee;

    public $latest;

    public $contributionLines;

    public $ytd;

    public $history;

    public function mount(): void
    {
        $this->employee = portal_user()?->employee;

        abort_unless($this->employee !== null, 403);

        $this->load();
    }

    protected function load(): void
    {
        $details = PayrollDetail::query()
            ->with(['payroll', 'deductionLines'])
            ->where('employee_id', $this->employee->getKey())
            ->whereHas('payroll', fn ($query) => $query->whereIn('status', [
                Payroll::STATUS_APPROVED,
                Payroll::STATUS_CLOSED,
            ]))
            ->get()
            ->sortByDesc(fn (PayrollDetail $detail): int => (int) ($detail->payroll?->payroll_date?->timestamp ?? 0))
            ->values();

        $this->latest = $details->first();
        $this->history = $details->take(6);
        $this->contributionLines = $this->latest === null ? collect() : $this->linesFor($this->latest);

        $this->ytd = EmployeePayrollYtd::query()
            ->where('company_id', $this->employee->company_id)
            ->where('employee_id', $this->employee->getKey())
            ->where('year', now()->year)
            ->first();
    }

    /**
     * @return Collection<int, array{label: string, employee: float, employer: float}>
     */
    protected function linesFor(PayrollDetail $detail): Collection
    {
        $lines = $detail->deductionLines
            ->filter(fn ($line): bool => (int) $line->employee_centavos !== 0 || (int) $line->employer_centavos !== 0)
            ->map(fn ($line): array => [
                'label' => (string) (($line->name ?: $line->code).($line->category === 'contribution' ? '' : ' ('.$line->category.')')),
                'employee' => ((int) $line->employee_centavos) / 100,
                'employer' => ((int) $line->employer_centavos) / 100,
            ]);

        if ($lines->isNotEmpty()) {
            return $lines->values();
        }

        $scheme = SchemeResolver::make(
            app(SectorManager::class)->forCompany((int) $detail->company_id)->socialInsuranceAgency(),
            [],
            GsisSchedule::default(),
        );

        return collect([
            [
                'label' => $scheme->code() === 'gsis' ? 'GSIS' : 'SSS',
                'employee' => (float) ($scheme->code() === 'gsis' ? $detail->gsis_employee : $detail->sss_employee + $detail->sss_provident_employee),
                'employer' => (float) ($scheme->code() === 'gsis' ? $detail->gsis_employer : $detail->sss_employer + $detail->sss_provident_employer),
            ],
            ['label' => 'PhilHealth', 'employee' => (float) $detail->philhealth_employee, 'employer' => (float) $detail->philhealth_employer],
            ['label' => 'Pag-IBIG', 'employee' => (float) $detail->hdmf_employee, 'employer' => (float) $detail->hdmf_employer],
            ['label' => 'Withholding tax', 'employee' => (float) $detail->withholding_tax, 'employer' => 0.0],
        ])->filter(fn (array $line): bool => abs($line['employee']) >= 0.005 || abs($line['employer']) >= 0.005)->values();
    }

    public function render()
    {
        return view('livewire.portal.payroll.contributions')
            ->title($this->title)
            ->layout('layouts.portal');
    }
}
