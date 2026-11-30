<?php

namespace App\Jurisdictions\Philippines\Government\Services;

use App\Jurisdictions\Philippines\Attendance\Dtr\SettingsProvider;
use App\Jurisdictions\Philippines\Government\Legacy\LegacyLeaveStore;
use App\Jurisdictions\Philippines\Government\Legacy\TimesheetDtrStore;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\Timesheet;
use App\Sectors\SectorManager;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use KawayanMedia\DtrPdf\Config\DtrSettings;
use KawayanMedia\DtrPdf\Service\DtrRecorder;
use KawayanMedia\LeaveForms\Service\LeaveApplicationService;
use KawayanMedia\LeaveForms\Service\LeaveCardService;

/**
 * Writes the Government (CSC) leave card.
 *
 * Two facts reach the card: an approved leave application spends VL or SL
 * credits, and the late and undertime minutes of a month are posted as one
 * "UT" row. Both go through the kawayanmedia packages, so the row shapes match
 * the legacy iHRMIS ledger.
 */
final class LeaveCardPoster
{
    /** Leave codes that never carry pay. */
    private const UNPAID_CODES = ['LWP', 'LWOP', 'VLWOP', 'SLWOP'];

    private const VACATION_CODES = ['VL'];

    private const SICK_CODES = ['SL'];

    /**
     * Whether the card applies to the company: Government only, and only when
     * the ledger table exists.
     */
    public function appliesTo(?int $companyId): bool
    {
        if ($companyId === null || ! Schema::hasTable('leave_card')) {
            return false;
        }

        return app(SectorManager::class)->isGovernment($companyId);
    }

    /**
     * Posts the earning of one period (1.25 a month, 0.625 a semi-monthly
     * cut-off).
     */
    public function earn(int $employeeId, int $year, int $month, float $amount = LeaveCardService::MONTHLY_EARNING): bool
    {
        return $this->card()->earnMonth((string) $employeeId, $year, $month, $amount);
    }

    /**
     * Posts the paid and unpaid days of an approved leave request.
     *
     * The approver passes the days that were actually written to the
     * timesheet, so a weekend inside the range never reaches the card.
     *
     * @return int the number of card rows written or updated
     */
    public function postApprovedLeave(LeaveRequest $leaveRequest, float $paidDays, float $unpaidDays): int
    {
        $companyId = (int) $leaveRequest->company_id;

        if (! $this->appliesTo($companyId)) {
            return 0;
        }

        $code = $this->leaveCode($leaveRequest);
        $action = $this->actionTaken($leaveRequest);
        $date = $leaveRequest->date_from?->toDateString() ?? now()->toDateString();
        $employeeId = (string) $leaveRequest->employee_id;
        $leaveTypeId = (int) $leaveRequest->leave_type_id;

        $written = 0;

        $kind = $this->kindForCode($code);

        app(TenantContext::class)->run($companyId, function () use ($kind, $paidDays, $unpaidDays, $employeeId, $action, $date, $leaveTypeId, &$written): void {
            if ($kind !== null && $paidDays > 0) {
                $this->card()->spend($employeeId, $kind, $paidDays, $action, $date, $leaveTypeId);
                $written++;
            }

            if ($unpaidDays > 0) {
                $this->card()->spend($employeeId, 'wop', $unpaidDays, $action.' (WOP)', $date, $leaveTypeId);
                $written++;
            }
        });

        return $written;
    }

    /**
     * Re-posts the monthly undertime row from the timesheet minutes.
     *
     * @return array<string, mixed>|null the row written, or null when the month has no undertime
     */
    public function postUndertimeForMonth(int $companyId, int $employeeId, int $year, int $month): ?array
    {
        if (! $this->appliesTo($companyId)) {
            return null;
        }

        $start = CarbonImmutable::create($year, $month, 1)->startOfDay();
        $end = $start->endOfMonth()->startOfDay();

        return app(TenantContext::class)->run($companyId, function () use ($employeeId, $year, $month, $start, $end): ?array {
            $minutes = (int) Timesheet::query()
                ->where('employee_id', $employeeId)
                ->whereBetween('log_date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw('COALESCE(SUM(late_minutes + undertime_minutes), 0) as minutes')
                ->value('minutes');

            $recorder = new DtrRecorder(new TimesheetDtrStore);
            $enabled = DtrSettings::fromProvider(new SettingsProvider)->tardyAutoDeduct;

            return $recorder->postUndertime((string) $employeeId, $month, $year, $minutes * 60, $enabled);
        });
    }

    /**
     * Posts the undertime of every employee on a processed payroll run.
     *
     * The card is a monthly ledger, so a semi-monthly cut-off updates the same
     * row with the month-to-date minutes.
     */
    public function postUndertimeForPayroll(Payroll $payroll): int
    {
        $companyId = (int) $payroll->company_id;

        if (! $this->appliesTo($companyId)) {
            return 0;
        }

        $months = $this->monthsBetween($payroll);

        return app(TenantContext::class)->run($companyId, function () use ($payroll, $companyId, $months): int {
            $employees = PayrollDetail::query()
                ->where('payroll_id', $payroll->getKey())
                ->distinct()
                ->pluck('employee_id');

            $posted = 0;

            foreach ($employees as $employeeId) {
                foreach ($months as [$year, $month]) {
                    if ($this->postUndertimeForMonth($companyId, (int) $employeeId, $year, $month) !== null) {
                        $posted++;
                    }
                }
            }

            return $posted;
        });
    }

    /**
     * Backfills the card from approved rows of the legacy `leave_applications`
     * table, which the old screen never posted.
     *
     * @return int the number of card rows a dry run would write
     */
    public function backfillLegacyApplications(string $from, string $to, ?int $companyId = null, bool $apply = false): int
    {
        if (! Schema::hasTable('leave_card') || ! Schema::hasTable('leave_applications')) {
            return 0;
        }

        $rows = DB::table('leave_applications')
            ->where('approved', 1)
            ->whereNull('deleted_at')
            ->whereBetween('date_encode', [$from, $to])
            ->when($companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('id')
            ->get();

        $posted = 0;
        $codes = [];

        foreach ($rows as $row) {
            $rowCompanyId = (int) ($row->company_id ?? 0);

            if (! $this->appliesTo($rowCompanyId)) {
                continue;
            }

            $leaveTypeId = (int) $row->leave_type_id;
            $codes[$leaveTypeId] ??= $this->legacyCode($leaveTypeId);
            $kind = $this->kindForCode($codes[$leaveTypeId]);
            $days = (float) ($row->days ?? 0);

            if ($kind === null || $days <= 0) {
                continue;
            }

            [$start, $end] = $this->legacyDates($row);

            if ($start === null) {
                continue;
            }

            if (! $apply) {
                $posted++;

                continue;
            }

            app(TenantContext::class)->run($rowCompanyId, function () use ($row, $kind, $days, $start, $end): void {
                $this->card()->spend(
                    (string) $row->employee_id,
                    $kind,
                    $days,
                    $this->legacyAction($start, $end),
                    $start,
                    (int) $row->leave_type_id,
                );
            });

            $posted++;
        }

        return $posted;
    }

    /**
     * The VL and SL balances the card folds to.
     *
     * @return array{vacation: float, sick: float}
     */
    public function balances(int $employeeId): array
    {
        return (new LeaveApplicationService(new LegacyLeaveStore))->balances((string) $employeeId);
    }

    /**
     * @return list<array{0: int, 1: int}>
     */
    private function monthsBetween(Payroll $payroll): array
    {
        $from = $payroll->date_from ? CarbonImmutable::parse($payroll->date_from) : CarbonImmutable::now();
        $to = $payroll->date_to ? CarbonImmutable::parse($payroll->date_to) : $from;

        $months = [];

        foreach (CarbonPeriod::create($from->startOfMonth(), '1 month', $to->startOfMonth()) as $month) {
            $months[$month->format('Y-m')] = [(int) $month->format('Y'), (int) $month->format('n')];
        }

        return array_values($months);
    }

    private function kindForCode(string $code): ?string
    {
        return match (true) {
            in_array($code, self::VACATION_CODES, true) => 'vacation',
            in_array($code, self::SICK_CODES, true) => 'sick',
            in_array($code, self::UNPAID_CODES, true) => 'wop',
            default => null,
        };
    }

    private function leaveCode(LeaveRequest $leaveRequest): string
    {
        $code = $leaveRequest->leave()->withoutGlobalScopes()->first()?->code;

        return strtoupper(trim((string) $code));
    }

    private function legacyCode(mixed $leaveTypeId): string
    {
        $code = DB::table('leave_types')
            ->where('id', (int) $leaveTypeId)
            ->value('code');

        return strtoupper(trim((string) $code));
    }

    /**
     * "February 2-4, 2026", the label the leave card prints.
     */
    private function actionTaken(LeaveRequest $leaveRequest): string
    {
        $from = CarbonImmutable::parse($leaveRequest->date_from);
        $to = CarbonImmutable::parse($leaveRequest->date_to);

        $days = $from->day === $to->day
            ? (string) $from->day
            : $from->day.'-'.$to->day;

        return sprintf('%s %s, %s', $from->format('F'), $days, $from->format('Y'));
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function legacyDates(object $row): array
    {
        $month = (int) ($row->month ?? 0);
        $year = (int) ($row->year ?? 0);
        $multiple = (string) ($row->multiple ?? '');

        if ($month < 1 || $year < 1900 || $multiple === '') {
            return [null, null];
        }

        $startDay = str_contains($multiple, '-') ? substr($multiple, 0, (int) strpos($multiple, '-')) : $multiple;
        $startDay = (int) preg_replace('/[^0-9]/', '', $startDay);

        if ($startDay < 1) {
            return [null, null];
        }

        $start = CarbonImmutable::create($year, $month, $startDay);
        $endMonth = (int) ($row->month5 ?? 0) ?: $month;
        $endYear = (int) ($row->year5 ?? 0) ?: $year;
        $endMultiple = (string) ($row->multiple5 ?? '');

        if ($endMultiple === '' && str_contains($multiple, '-')) {
            $endMultiple = substr($multiple, (int) strpos($multiple, '-') + 1);
        }

        $endDay = (int) preg_replace('/[^0-9]/', '', $endMultiple ?: (string) $startDay);

        if ($endDay < 1) {
            $endDay = $startDay;
        }

        return [$start->toDateString(), CarbonImmutable::create($endYear, $endMonth, $endDay)->toDateString()];
    }

    private function legacyAction(string $start, string $end): string
    {
        $from = CarbonImmutable::parse($start);
        $to = CarbonImmutable::parse($end);

        $days = $from->day === $to->day ? (string) $from->day : $from->day.'-'.$to->day;

        return sprintf('%s %s, %s', $from->format('F'), $days, $from->format('Y'));
    }

    private function card(): LeaveCardService
    {
        return new LeaveCardService(new LegacyLeaveStore);
    }
}
