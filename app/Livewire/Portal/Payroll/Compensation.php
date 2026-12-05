<?php

namespace App\Livewire\Portal\Payroll;

use App\Models\EmployeeCompensation;
use Livewire\Component;

class Compensation extends Component
{
    public string $title = 'My Compensation';

    public $employee;

    public $employment;

    /**
     * @var array<string, array<int, array{id: int, name: string, amount: float, period: string}>>
     */
    public array $compensations = [];

    public function mount(): void
    {
        $this->employee = portal_user()?->employee;

        abort_unless($this->employee !== null, 403);

        $this->load();
    }

    protected function load(): void
    {
        $this->employment = $this->employee->activeEmployment
            ?? $this->employee->employments()->latest('start_date')->first();

        $this->compensations = EmployeeCompensation::query()
            ->with('compensation')
            ->where('employee_id', $this->employee->getKey())
            ->where('status', '!=', EmployeeCompensation::STATUS_CANCELLED)
            ->orderBy('compensation_id')
            ->get()
            ->filter(fn (EmployeeCompensation $line): bool => $line->is_active_format)
            ->groupBy(fn (EmployeeCompensation $line): string => (string) ($line->compensation?->group ?: 'Other'))
            ->map(fn ($lines) => $lines->map(fn (EmployeeCompensation $line): array => [
                'id' => (int) $line->getKey(),
                'name' => (string) ($line->compensation?->name ?? 'Compensation'),
                'amount' => (float) $line->amount,
                'period' => $line->is_never_expires
                    ? 'Permanent'
                    : trim(($line->valid_date_from?->toFormattedDateString() ?? '').' – '.($line->valid_date_to?->toFormattedDateString() ?? 'ongoing')),
            ])->values()->all())
            ->all();
    }

    public function render()
    {
        return view('livewire.portal.payroll.compensation')
            ->title($this->title)
            ->layout('layouts.portal');
    }
}
