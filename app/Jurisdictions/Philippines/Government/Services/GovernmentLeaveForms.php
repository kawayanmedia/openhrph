<?php

namespace App\Jurisdictions\Philippines\Government\Services;

use App\Jurisdictions\Philippines\Government\Models\LeaveCardEntry;
use App\Jurisdictions\Philippines\Government\Models\ServiceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Office;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use KawayanMedia\LeaveForms\Config\FormLayout;
use KawayanMedia\LeaveForms\Config\FormOptions;
use KawayanMedia\LeaveForms\Document\LeaveApplication;
use KawayanMedia\LeaveForms\Document\LeaveCertification;
use KawayanMedia\LeaveForms\Document\ServiceRecord as ServiceRecordDocument;
use KawayanMedia\LeaveForms\Document\StatementOfLeave;
use KawayanMedia\LeaveForms\FormRenderer;
use KawayanMedia\LeaveForms\Model\Employee as LeaveEmployee;
use KawayanMedia\LeaveForms\Model\LeaveBalance;
use KawayanMedia\LeaveForms\Model\LeaveYearRow;
use KawayanMedia\LeaveForms\Model\Office as LeaveOffice;
use KawayanMedia\LeaveForms\Model\Signatory;
use KawayanMedia\LeaveForms\Model\WorkHistoryRow;

/**
 * Builds the CSC leave forms from the Government tables.
 *
 * The documents themselves live in kawayanmedia/leave-forms; this service only
 * maps the application's employee, leave request, service records and leave
 * card rows onto the package models.
 */
final class GovernmentLeaveForms
{
    /**
     * The leave types the printed CS form pre-numbers.
     *
     * @var array<string, int>
     */
    private const FORM_TYPES = [
        'VL' => 1,
        'SL' => 2,
        'SPL' => 3,
        'PL' => 4,
        'ML' => 5,
        'SPL-SP' => 6,
        'FL' => 7,
        'MON' => 9,
        'CL' => 10,
        'REHAB' => 11,
        'STUDY' => 12,
        'CAL' => 13,
        'VSL' => 15,
        'SLWOP' => 16,
        'VLWOP' => 17,
        'LWP' => 19,
        'SLW' => 20,
        'TERM' => 21,
        'CENT. LEAVE' => 22,
        'RUR. SERVICE' => 23,
        'CSC MC. NO.2 S.2012' => 24,
    ];

    public function __construct(private readonly LeaveCardPoster $poster) {}

    public function renderer(): FormRenderer
    {
        return new FormRenderer(
            FormLayout::legacyIhrmis(),
            new FormOptions(printedOn: now(), lguCity: (string) config('app.name')),
        );
    }

    /**
     * The CS Form 6 of one leave request, with the current credit balances.
     */
    public function leaveApplication(LeaveRequest $leaveRequest): LeaveApplication
    {
        $employee = $leaveRequest->employee()->firstOrFail();
        $leave = $leaveRequest->leave()->withoutGlobalScopes()->first();
        $from = CarbonImmutable::parse($leaveRequest->date_from);
        $to = CarbonImmutable::parse($leaveRequest->date_to);
        $balances = $this->poster->balances((int) $employee->getKey());

        $sameMonth = $from->format('Y-m') === $to->format('Y-m');

        return new LeaveApplication(
            employee: $this->employeeModel($employee),
            office: $this->officeModel($employee),
            balance: new LeaveBalance($balances['vacation'], $balances['sick']),
            applicationId: (string) $leaveRequest->getKey(),
            leaveTypeId: $this->formLeaveTypeId($leave?->code, (int) $leaveRequest->leave_type_id),
            leaveTypeName: (string) ($leave?->name ?? ''),
            days: (float) ($leaveRequest->days_with_pay ?? 0) + (float) ($leaveRequest->days_without_pay ?? 0),
            month: $from->format('m'),
            fromDay: $sameMonth ? $this->dayRange($from, $to) : (string) $from->day,
            year: $from->format('Y'),
            secondMonth: $sameMonth ? '' : $to->format('m'),
            secondFromDay: $sameMonth ? '' : (string) $to->day,
            secondYear: $sameMonth ? '' : $to->format('Y'),
            salary: (float) $employee->basic_salary,
            filedOn: $leaveRequest->date_filed,
            lastEarned: now(),
            certifiedBy: $this->signatory($employee),
        );
    }

    /**
     * Certificate of leave credits.
     */
    public function leaveCertification(Employee $employee): LeaveCertification
    {
        $balances = $this->poster->balances((int) $employee->getKey());

        return new LeaveCertification(
            employee: $this->employeeModel($employee),
            office: $this->officeModel($employee),
            balance: new LeaveBalance($balances['vacation'], $balances['sick']),
            noticedBy: $this->signatory($employee),
            issuedOn: now(),
        );
    }

    /**
     * Statement of leave, folded from the leave card the same way the legacy
     * report folded it.
     */
    public function statementOfLeave(Employee $employee): StatementOfLeave
    {
        $rows = LeaveCardEntry::query()
            ->where('employee_id', $employee->getKey())
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $years = [];

        foreach ($rows as $row) {
            if ($row->period === null) {
                continue;
            }

            $year = (int) $row->period->format('Y');
            $years[$year] ??= ['vacation_earned' => 0.0, 'sick_earned' => 0.0, 'vacation_spent' => 0.0, 'sick_spent' => 0.0];

            $years[$year]['vacation_earned'] += (float) $row->v_earned;
            $years[$year]['sick_earned'] += (float) $row->s_earned;
            $years[$year]['vacation_spent'] += (float) $row->v_abs;
            $years[$year]['sick_spent'] += (float) $row->s_abs;
        }

        $forwarded = $rows
            ->filter(fn (LeaveCardEntry $row): bool => str_starts_with(strtolower((string) $row->particulars), 'bal'))
            ->last();

        return new StatementOfLeave(
            employee: $this->employeeModel($employee),
            office: $this->officeModel($employee),
            years: $years,
            forwarded: $forwarded === null ? null : new LeaveYearRow(
                period: (string) $forwarded->particulars,
                vacationBalance: (float) $forwarded->v_balance,
                sickBalance: (float) $forwarded->s_balance,
            ),
            stepSalary: (float) $employee->basic_salary,
            prepared: $this->signatory($employee),
            asOf: now(),
        );
    }

    /**
     * The employee's service record.
     */
    public function serviceRecord(Employee $employee): ServiceRecordDocument
    {
        $work = ServiceRecord::query()
            ->where('employee_id', $employee->getKey())
            ->orderBy('date_from')
            ->get()
            ->map(fn (ServiceRecord $record): WorkHistoryRow => new WorkHistoryRow(
                dateFrom: $record->date_from,
                dateTo: $record->date_to,
                position: (string) $record->designation,
                company: (string) $record->office_entity,
                status: (string) $record->status,
            ))
            ->all();

        if ($work === []) {
            $work = DB::table('pds_work_experience')
                ->where('company_id', $employee->company_id)
                ->where('employee_id', $employee->getKey())
                ->get()
                ->map(fn (object $row): WorkHistoryRow => WorkHistoryRow::fromArray((array) $row))
                ->all();
        }

        return new ServiceRecordDocument(
            employee: $this->employeeModel($employee),
            work: $work,
            prepared: $this->signatory($employee),
        );
    }

    private function employeeModel(Employee $employee): LeaveEmployee
    {
        $employee->loadMissing('office');

        return new LeaveEmployee(
            id: (string) $employee->getKey(),
            firstName: (string) $employee->first_name,
            middleName: (string) $employee->middle_name,
            lastName: (string) $employee->last_name,
            position: (string) $employee->position,
            officeId: (string) ($employee->office_id ?? ''),
            detailedOfficeId: (string) ($employee->detailed_office_id ?? ''),
            salaryGrade: (string) ($employee->salary_grade ?? ''),
            step: (string) ($employee->step ?? ''),
            birthDate: $employee->birth_date,
            firstDayOfService: $employee->date_hired,
            officeHead: $employee->office?->head,
            officeHeadPosition: $employee->office?->position,
        );
    }

    private function officeModel(Employee $employee): LeaveOffice
    {
        $office = $employee->office;

        return $office instanceof Office
            ? new LeaveOffice(
                name: (string) $office->name,
                code: (string) $office->code,
                head: (string) $office->head,
                headPosition: (string) $office->position,
                salaryGradeType: (string) $office->salary_grade_type,
            )
            : new LeaveOffice;
    }

    private function signatory(Employee $employee): Signatory
    {
        $office = $employee->office;

        return new Signatory(
            name: (string) ($office?->head ?? ''),
            position: (string) ($office?->position ?? ''),
        );
    }

    private function dayRange(CarbonImmutable $from, CarbonImmutable $to): string
    {
        return $from->day === $to->day
            ? (string) $from->day
            : $from->day.'-'.$to->day;
    }

    private function formLeaveTypeId(?string $code, int $fallback): int
    {
        return self::FORM_TYPES[strtoupper(trim((string) $code))] ?? ($fallback <= 24 ? $fallback : 0);
    }
}
