<?php

namespace App\Livewire\Admin\Payroll;

use App\Jobs\NotifyPayslipsReleased;
use App\Jobs\ProcessPayrollJob;
use App\Models\Payroll;
use App\Models\PayrollDate;
use App\Models\PayrollDetail;
use App\Services\Attendance\TimesheetPeriodLock;
use App\Services\HrAudit;
use App\Services\Payroll\Engine\EngineManager;
use App\Services\Payroll\Engine\EngineResult;
use App\Services\Payroll\Engine\PayrollEngineException;
use App\Services\Payroll\PayrollAttendance;
use App\Services\Payroll\PayrollAudit;
use App\Services\Payroll\PayrollJournalService;
use App\Services\Payroll\PayrollPeriodState;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class PayrollRun extends Component
{
    public int $payrollId;

    public string $status = 'open';

    /** @var array<int, array<string, mixed>> */
    public array $payslips = [];

    /** @var array<int, string> */
    public array $warnings = [];

    public ?string $error = null;

    public ?string $summary = null;

    public ?string $notice = null;

    public string $reopenReason = '';

    public string $overrideReason = '';

    public string $reviewNote = '';

    public string $approvalOverrideReason = '';

    public bool $previewed = false;

    public function mount(Payroll $payroll): void
    {
        $this->authorizePayroll($payroll);

        $this->payrollId = (int) $payroll->getKey();
        $this->status = (string) $payroll->status;

        if (in_array($this->status, [Payroll::STATUS_OPEN, 'draft', 'failed'], true)) {
            $this->preview();
        } elseif ($payroll->payrollDetails()->exists()) {
            $this->loadStoredDetails($payroll);
        }
    }

    public function payroll(): Payroll
    {
        return Payroll::query()->findOrFail($this->payrollId);
    }

    public function preview(?EngineManager $manager = null): void
    {
        $manager ??= app(EngineManager::class);

        $payroll = $this->payroll();

        try {
            $result = $manager->engine()->preview($payroll);
        } catch (PayrollEngineException $e) {
            $this->error = $e->getMessage();
            $this->previewed = true;

            return;
        }

        $this->applyResult($result);
        $this->summary = sprintf(
            '%d employees · gross '.currency_symbol().'%s · deductions '.currency_symbol().'%s · net '.currency_symbol().'%s',
            $result->employees, $result->gross, $result->deductions, $result->net
        );
    }

    /**
     * Approval needs an override reason when no independent review exists or
     * when the same user processed and approved the run.
     */
    public function requiresApprovalOverride(): bool
    {
        $payroll = $this->payroll();

        if ($payroll->status !== Payroll::STATUS_PROCESSED) {
            return false;
        }

        return $payroll->reviewed_by === null
            || (int) $payroll->processed_by === (int) Auth::id()
            || (int) $payroll->reviewed_by === (int) $payroll->processed_by;
    }

    public function process(): void
    {
        $this->error = null;
        $this->notice = null;

        $this->authorizePayroll($payroll = $this->payroll());

        $attendance = app(PayrollAttendance::class);
        $missing = $attendance->missingEmployees($payroll);
        $premiumsOff = $attendance->statutoryPremiumsOff($payroll);

        if (($missing->isNotEmpty() && $attendance->paysWithoutTimesheet((int) $payroll->company_id))
            && trim($this->overrideReason) === '') {
            $this->error = $missing->count().' employee(s) have no attendance for this period. Enter an override reason before processing.';

            return;
        }

        if ($premiumsOff->isNotEmpty() && trim($this->overrideReason) === '') {
            $this->error = $premiumsOff->count().' employee(s) have every statutory premium switch off (rest day, holiday, overtime, night differential). Turn them on or enter an override reason.';

            return;
        }

        $queued = DB::transaction(function () use ($missing, $premiumsOff): bool {
            $payroll = Payroll::query()->lockForUpdate()->findOrFail($this->payrollId);
            $this->authorizePayroll($payroll);

            if (! in_array($payroll->status, [
                Payroll::STATUS_OPEN, 'draft', 'failed', Payroll::STATUS_PROCESSED,
            ], true)) {
                $this->error = in_array($payroll->status, [Payroll::STATUS_QUEUED, Payroll::STATUS_RUNNING], true)
                    ? 'This payroll is already queued or processing.'
                    : 'This payroll is approved and locked. Reopen it before processing again.';

                return false;
            }

            $attributes = [
                'status' => Payroll::STATUS_QUEUED,
                'failed_reason' => null,
                'processed_by' => Auth::id(),
            ];

            if ($missing->isNotEmpty()) {
                $attributes['override_reason'] = trim($this->overrideReason);
                $attributes['override_by'] = Auth::id();
                $attributes['override_at'] = now();
            }

            $payroll->forceFill($attributes)->save();

            if ($missing->isNotEmpty()) {
                PayrollAudit::record($payroll, 'no_attendance_override', trim($this->overrideReason), [
                    'missing_employees' => $missing->modelKeys(),
                ]);
            }

            if ($premiumsOff->isNotEmpty()) {
                PayrollAudit::record($payroll, 'statutory_premium_override', trim($this->overrideReason), [
                    'employees' => $premiumsOff->modelKeys(),
                ]);
            }

            PayrollAudit::record($payroll, 'processing_queued');

            return true;
        });

        if (! $queued) {
            return;
        }

        $this->status = Payroll::STATUS_QUEUED;

        try {
            ProcessPayrollJob::dispatchFor($this->payroll()->refresh());
        } catch (\\Throwable $exception) {
            Payroll::query()
                ->whereKey($this->payrollId)
                ->where('status', Payroll::STATUS_QUEUED)
                ->update([
                    'status' => 'failed',
                    'failed_reason' => $exception->getMessage(),
                    'updated_at' => now(),
                ]);

            $this->status = 'failed';
            $this->error = 'Payroll could not be queued. Please retry.';
            report($exception);

            return;
        }

        $this->notice = 'Payroll processing started.';
        session()->flash('admin.action', 'Payroll processing started.');
        $this->redirectRoute('admin.payroll.run', ['payroll' => $this->payrollId], navigate: true);
    }

    /**
     * Approval needs an override reason when no independent review exists or
     * when the same user processed and approved the run.
     */
    public function requiresApprovalOverride(): bool
    {
        $payroll = $this->payroll();

        if ($payroll->status !== Payroll::STATUS_PROCESSED) {
            return false;
        }

        return $payroll->reviewed_by === null
            || (int) $payroll->processed_by === (int) Auth::id()
            || (int) $payroll->reviewed_by === (int) $payroll->processed_by;
    }

    public function review(): void
    {
        $this->error = null;
        $this->notice = null;

        DB::transaction(function (): void {
            $payroll = Payroll::query()->lockForUpdate()->findOrFail($this->payrollId);
            $this->authorizePayroll($payroll);

            if ($payroll->status !== Payroll::STATUS_PROCESSED) {
                $this->error = 'Only a processed payroll can be reviewed.';

                return;
            }

            $payroll->forceFill([
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ])->save();

            PayrollAudit::record($payroll, 'reviewed', trim($this->reviewNote) ?: null);
        });

        if ($this->error !== null) {
            return;
        }

        $this->reviewNote = '';
        $this->notice = 'Payroll marked as reviewed.';
        session()->flash('admin.saved', 'Payroll marked as reviewed.');
    }

    public function approve(): void
    {
        $this->error = null;
        $this->notice = null;

        $approved = DB::transaction(function (): bool {
            $payroll = Payroll::query()->lockForUpdate()->findOrFail($this->payrollId);
            $this->authorizePayroll($payroll);

            if ($payroll->status !== Payroll::STATUS_PROCESSED) {
                $this->error = 'Only a processed payroll can be approved.';

                return false;
            }

            $needsReview = $payroll->reviewed_by === null;
            $sameUser = (int) $payroll->processed_by === (int) Auth::id();
            $selfReview = $payroll->reviewed_by !== null
                && (int) $payroll->reviewed_by === (int) $payroll->processed_by;

            if (($needsReview || $sameUser || $selfReview) && trim($this->approvalOverrideReason) === '') {
                $this->error = $needsReview
                    ? 'This payroll has not been reviewed. Enter an override reason to approve without an independent review.'
                    : ($selfReview
                        ? 'The processor reviewed this payroll. Enter an override reason or have a different reviewer sign off.'
                        : 'You processed this payroll. Enter an override reason to approve it without a different approver.');

                return false;
            }

            if ($needsReview || $sameUser || $selfReview) {
                PayrollAudit::record($payroll, 'approval_segregation_override', trim($this->approvalOverrideReason), [
                    'reviewed_by' => $payroll->reviewed_by,
                    'processed_by' => $payroll->processed_by,
                ]);
            }

            $payroll->forceFill([
                'status' => Payroll::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => Auth::id(),
            ])->save();

            app(PayrollPeriodState::class)->mark($payroll, PayrollDate::STATUS_CLOSED);

            $lockedTimesheets = app(TimesheetPeriodLock::class)->lock($payroll);

            HrAudit::record((int) $payroll->company_id, 'timesheet_period_locked', null, null, [
                'payroll_id' => $payroll->getKey(),
                'timesheets' => $lockedTimesheets,
                'date_from' => $payroll->date_from?->toDateString(),
                'date_to' => $payroll->date_to?->toDateString(),
            ]);

            app(PayrollJournalService::class)->post($payroll);
            PayrollAudit::record($payroll, 'approved');

            return true;
        });

        if (! $approved) {
            return;
        }

        NotifyPayslipsReleased::dispatch($this->payrollId);

        $this->status = Payroll::STATUS_APPROVED;
        $this->notice = 'Payroll approved and locked.';
        session()->flash('admin.saved', 'Payroll approved and locked.');
    }

    public function reopen(): void
    {
        $this->error = null;
        $this->notice = null;

        $this->authorizePayroll($this->payroll());

        if (! Auth::user()?->owner) {
            abort(403, 'Only the company owner can reopen an approved payroll.');
        }

        $reason = trim($this->reopenReason);

        if ($reason === '') {
            $this->error = 'Enter a reason before reopening an approved payroll.';

            return;
        }

        $reopened = DB::transaction(function () use ($reason): bool {
            $payroll = Payroll::query()->lockForUpdate()->findOrFail($this->payrollId);
            $this->authorizePayroll($payroll);

            if (! in_array($payroll->status, [Payroll::STATUS_APPROVED, Payroll::STATUS_CLOSED], true)) {
                $this->error = 'Only an approved or closed payroll can be reopened.';

                return false;
            }

            $payroll->forceFill([
                'status' => Payroll::STATUS_PROCESSED,
                'approved_at' => null,
                'approved_by' => null,
                'reviewed_at' => null,
                'reviewed_by' => null,
                'reopened_at' => now(),
                'reopened_by' => Auth::id(),
                'reopen_reason' => $reason,
            ])->save();

            app(PayrollPeriodState::class)->mark($payroll, PayrollDate::STATUS_OPEN);
            app(PayrollJournalService::class)->reverse($payroll, $reason);

            $unlockedTimesheets = app(TimesheetPeriodLock::class)->unlock($payroll);

            HrAudit::record((int) $payroll->company_id, 'timesheet_period_unlocked', null, $reason, [
                'payroll_id' => $payroll->getKey(),
                'timesheets' => $unlockedTimesheets,
                'date_from' => $payroll->date_from?->toDateString(),
                'date_to' => $payroll->date_to?->toDateString(),
            ]);

            PayrollAudit::record($payroll, 'reopened', $reason);

            return true;
        });

        if (! $reopened) {
            return;
        }

        $this->reopenReason = '';
        $this->status = Payroll::STATUS_PROCESSED;
        $this->notice = 'Payroll reopened for review.';
        session()->flash('admin.action', 'Payroll reopened for review.');
    }

    public function render()
    {
        $payroll = $this->payroll();

        return view('livewire.admin.payroll.payroll-run', [
            'payroll' => $payroll,
            'details' => $payroll->payrollDetails()->with('employee')->orderBy('id')->get(),
            'employees' => $this->payslips,
            'missingEmployees' => app(PayrollAttendance::class)->missingEmployees($payroll)->count(),
        ])->title('Payroll run');
    }

    protected function applyResult(EngineResult $result): void
    {
        $this->payslips = $result->payslips;
        $this->warnings = $result->warnings;
        $this->previewed = true;
        $this->error = null;
    }

    protected function loadStoredDetails(Payroll $payroll): void
    {
        $storedWarnings = is_array($payroll->warnings) ? $payroll->warnings : [];

        $detailWarnings = $payroll->payrollDetails()->get()
            ->flatMap(fn (PayrollDetail $detail) => is_array($detail->warnings) ? $detail->warnings : [])
            ->all();

        $this->warnings = array_values(array_unique(array_merge($storedWarnings, $detailWarnings)));

        $this->payslips = $payroll->payrollDetails()->with(['employee', 'deductionLines'])->get()->map(function (PayrollDetail $detail): array {
            $statutoryLines = $detail->deductionLines
                ->where('source', 'statutory')
                ->where('category', '!=', 'tax')
                ->sum('employee_centavos');

            return [
                'employee_id' => $detail->employee_id,
                'employee_number' => $detail->employee?->employee_number,
                'name' => trim(($detail->employee?->first_name ?? '').' '.($detail->employee?->last_name ?? '')),
                'gross' => number_format($detail->gross_income, 2, '.', ''),
                'taxable_income' => number_format($detail->taxable_income, 2, '.', ''),
                'withholding_tax' => number_format($detail->withholding_tax, 2, '.', ''),
                'sss_employee' => number_format($detail->sss_employee + $detail->sss_provident_employee + $detail->gsis_employee, 2, '.', ''),
                'philhealth_employee' => number_format($detail->philhealth_employee, 2, '.', ''),
                'pagibig_employee' => number_format($detail->hdmf_employee, 2, '.', ''),
                'statutory_deductions' => number_format(
                    $detail->deductionLines->isNotEmpty()
                        ? $statutoryLines / 100
                        : $detail->sss_employee + $detail->sss_provident_employee + $detail->philhealth_employee + $detail->hdmf_employee + $detail->gsis_employee,
                    2,
                    '.',
                    '',
                ),
                'total_deductions' => number_format($detail->total_deductions, 2, '.', ''),
                'net_pay' => number_format($detail->net_pay, 2, '.', ''),
            ];
        })->all();

        $this->previewed = true;
    }

    protected function authorizePayroll(Payroll $payroll): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless((int) $payroll->company_id === (int) Auth::user()?->company_id, 404);
    }
}
