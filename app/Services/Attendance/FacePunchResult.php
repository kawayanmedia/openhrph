<?php

namespace App\Services\Attendance;

use App\Models\Employee;
use Carbon\CarbonImmutable;

final readonly class FacePunchResult
{
    /**
     * @param  array<string, mixed>|null  $employee
     * @param  array<string, mixed>|null  $punch
     */
    public function __construct(
        public bool $ok,
        public string $code,
        public string $message,
        public ?array $employee = null,
        public ?array $punch = null,
    ) {}

    public static function noMatch(): self
    {
        return new self(false, 'no_match', 'Face not recognized. Please try again.');
    }

    public static function wrongEmployee(): self
    {
        return new self(false, 'wrong_employee', 'That face belongs to a different employee.');
    }

    public static function inactive(Employee $employee): self
    {
        return new self(
            false,
            'inactive_employee',
            $employee->first_name . '\'s record is not active. Ask HR for help.',
            self::employeePayload($employee),
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    public static function fromRecorder(Employee $employee, array $result, CarbonImmutable $moment): self
    {
        $employeePayload = self::employeePayload($employee);
        $status = $result['status'] ?? TimesheetLogRecorder::STATUS_REJECTED;

        if ($status === TimesheetLogRecorder::STATUS_ACCEPTED) {
            $direction = ((int) ($result['log_type'] ?? 0)) === 0 ? 'in' : 'out';
            $label = $direction === 'in' ? 'Time in' : 'Time out';

            return new self(
                true,
                'recorded',
                $label . ' recorded at ' . $moment->format('h:i A') . '.',
                $employeePayload,
                [
                    'direction' => $direction,
                    'date' => $moment->format('M d, Y'),
                    'time' => $moment->format('h:i A'),
                ],
            );
        }

        if ($status === TimesheetLogRecorder::STATUS_DUPLICATE) {
            $message = ($result['reason'] ?? null) === TimesheetLogRecorder::REASON_DEBOUNCE
                ? 'That punch was just recorded. Please wait a moment.'
                : 'That punch was already recorded.';

            return new self(false, 'duplicate', $message, $employeePayload);
        }

        $reason = $result['reason'] ?? null;

        return new self(
            false,
            $reason === TimesheetLogRecorder::REASON_LOCKED ? 'locked' : 'closed',
            $reason === TimesheetLogRecorder::REASON_LOCKED
                ? 'This timesheet is locked.'
                : 'Attendance for this payroll period is closed.',
            $employeePayload,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function employeePayload(Employee $employee): array
    {
        return [
            'id' => $employee->getKey(),
            'name' => trim(($employee->first_name ?? '') . ' ' . ($employee->last_name ?? '')),
            'employee_number' => $employee->employee_number,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'ok' => $this->ok,
            'code' => $this->code,
            'message' => $this->message,
            'employee' => $this->employee,
            'punch' => $this->punch,
        ], fn (mixed $value): bool => $value !== null);
    }
}
