<?php

namespace App\Services\Attendance;

use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Services\FaceRecognition\Exceptions\NotConfiguredException;
use App\Services\FaceRecognition\FaceRecognitionManager;
use Carbon\CarbonImmutable;

/**
 * Turns a recognised face into a timesheet punch.
 *
 * The recorder stays the single writer: it owns the debounce window, period
 * locks and punch ledger, so face punches behave exactly like portal, device
 * and API punches.
 */
final class FaceAttendanceService
{
    public function __construct(
        private readonly FaceRecognitionManager $manager,
        private readonly TimesheetLogRecorder $recorder,
    ) {}

    public function record(
        string $imageBytes,
        string $source = 'face_kiosk',
        ?Employee $expected = null,
    ): FacePunchResult {
        if (! $this->manager->isEnabled()) {
            throw NotConfiguredException::disabled();
        }

        $driver = $this->manager->driver();
        $match = $driver->search(
            $this->manager->collectionId(),
            $imageBytes,
            $this->manager->threshold(),
        );

        if ($match === null) {
            return FacePunchResult::noMatch();
        }

        $employee = Employee::query()
            ->with('faceProfile')
            ->whereKey((int) $match->externalId)
            ->first();

        if ($employee === null) {
            return FacePunchResult::noMatch();
        }

        $profile = $employee->faceProfile;

        if (! $profile instanceof EmployeeFaceProfile
            || ! $profile->isApproved()
            || ! hash_equals((string) $profile->face_id, $match->faceId)
        ) {
            return FacePunchResult::noMatch();
        }

        if ($expected !== null && (int) $expected->getKey() !== (int) $employee->getKey()) {
            return FacePunchResult::wrongEmployee();
        }

        if (in_array($employee->lifecycle_status, [
            Employee::LIFECYCLE_SEPARATED,
            Employee::LIFECYCLE_ARCHIVED,
        ], true)) {
            return FacePunchResult::inactive($employee);
        }

        $moment = CarbonImmutable::now();
        $result = $this->recorder->record($employee, $moment, $source);

        if (($result['status'] ?? null) === TimesheetLogRecorder::STATUS_ACCEPTED) {
            $profile->forceFill(['last_matched_at' => now()])->save();
        }

        return FacePunchResult::fromRecorder($employee, $result, $moment);
    }
}
