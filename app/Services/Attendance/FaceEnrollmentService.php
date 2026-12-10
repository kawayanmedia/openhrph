<?php

namespace App\Services\Attendance;

use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\User;
use App\Services\FaceRecognition\Data\FaceMatch;
use App\Services\FaceRecognition\Exceptions\FaceAlreadyEnrolledException;
use App\Services\FaceRecognition\Exceptions\FaceRecognitionException;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Services\HrAudit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Owns the employee face enrolment lifecycle.
 *
 * Admin enrolments are approved immediately. Self enrolments are kept as a
 * pending capture on the private disk until HR approves them; only approved
 * profiles are indexed in the provider collection.
 */
final class FaceEnrollmentService
{
    public function __construct(private readonly FaceRecognitionManager $manager) {}

    public function enrollByAdmin(Employee $employee, string $imageBytes, ?User $actor = null): EmployeeFaceProfile
    {
        $driver = $this->manager->driver();
        $collection = $this->manager->collectionId();
        $profile = $this->profile($employee);

        $this->assertNotOtherEmployee(
            $driver->search($collection, $imageBytes, $this->manager->threshold()),
            $employee,
        );

        if ($profile->face_id) {
            $driver->delete($collection, [$profile->face_id]);
        }

        $enrollment = $driver->enroll($collection, (string) $employee->getKey(), $imageBytes);

        $profile->fill([
            'status' => EmployeeFaceProfile::STATUS_APPROVED,
            'face_id' => $enrollment->faceId,
            'source' => EmployeeFaceProfile::SOURCE_ADMIN,
            'quality' => $enrollment->quality,
            'submitted_at' => now(),
            'approved_at' => now(),
            'approved_by' => $this->actorId($actor),
            'rejected_at' => null,
            'rejection_reason' => null,
        ]);

        $this->deletePendingImage($profile);
        $profile->save();
        $this->mirrorFaceId($employee, $enrollment->faceId);

        HrAudit::record(
            (int) $employee->company_id,
            'face_enrolled',
            (int) $employee->getKey(),
            'Face ID enrolled by an administrator',
            ['quality' => $enrollment->quality, 'source' => EmployeeFaceProfile::SOURCE_ADMIN],
        );

        return $profile->refresh();
    }

    public function submitSelf(Employee $employee, string $imageBytes, ?User $actor = null): EmployeeFaceProfile
    {
        $driver = $this->manager->driver();
        $collection = $this->manager->collectionId();
        $profile = $this->profile($employee);

        if ($profile->isApproved() || $profile->face_id !== null) {
            throw new FaceRecognitionException('Your Face ID is already active. Ask HR to replace it.');
        }

        $this->assertNotOtherEmployee(
            $driver->search($collection, $imageBytes, $this->manager->threshold()),
            $employee,
        );

        $this->deletePendingImage($profile);

        $path = $this->storePendingImage($employee, $imageBytes);

        $profile->fill([
            'status' => EmployeeFaceProfile::STATUS_PENDING,
            'pending_image_path' => $path,
            'source' => EmployeeFaceProfile::SOURCE_SELF,
            'quality' => null,
            'submitted_at' => now(),
            'approved_at' => null,
            'approved_by' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ]);

        $profile->save();

        HrAudit::record(
            (int) $employee->company_id,
            'face_enrollment_submitted',
            (int) $employee->getKey(),
            'Employee submitted a Face ID for approval',
            ['source' => EmployeeFaceProfile::SOURCE_SELF],
        );

        return $profile->refresh();
    }

    public function approve(EmployeeFaceProfile $profile, ?User $actor = null): EmployeeFaceProfile
    {
        if ($profile->isApproved()) {
            return $profile;
        }

        if (! $profile->isPending()) {
            throw new FaceRecognitionException('Only pending Face ID requests can be approved.');
        }

        $employee = $profile->employee;

        if ($employee === null) {
            throw new FaceRecognitionException('The employee record for this Face ID request is missing.');
        }

        $path = (string) $profile->pending_image_path;
        $imageBytes = $path !== '' ? Storage::disk('local')->get($path) : null;

        if (! is_string($imageBytes) || $imageBytes === '') {
            throw new FaceRecognitionException('The pending photo is missing. Ask the employee to submit again.');
        }

        $driver = $this->manager->driver();
        $collection = $this->manager->collectionId();

        $this->assertNotOtherEmployee(
            $driver->search($collection, $imageBytes, $this->manager->threshold()),
            $employee,
        );

        if ($profile->face_id) {
            $driver->delete($collection, [$profile->face_id]);
        }

        $enrollment = $driver->enroll($collection, (string) $employee->getKey(), $imageBytes);

        $profile->fill([
            'status' => EmployeeFaceProfile::STATUS_APPROVED,
            'face_id' => $enrollment->faceId,
            'quality' => $enrollment->quality,
            'approved_at' => now(),
            'approved_by' => $this->actorId($actor),
            'rejected_at' => null,
            'rejection_reason' => null,
        ]);

        $this->deletePendingImage($profile);
        $profile->save();
        $this->mirrorFaceId($employee, $enrollment->faceId);

        HrAudit::record(
            (int) $employee->company_id,
            'face_enrollment_approved',
            (int) $employee->getKey(),
            'Face ID enrollment approved',
            ['quality' => $enrollment->quality],
        );

        return $profile->refresh();
    }

    public function reject(EmployeeFaceProfile $profile, string $reason, ?User $actor = null): EmployeeFaceProfile
    {
        if (! $profile->isPending()) {
            throw new FaceRecognitionException('Only pending Face ID requests can be rejected.');
        }

        $employee = $profile->employee;

        $this->deletePendingImage($profile);

        $profile->fill([
            'status' => EmployeeFaceProfile::STATUS_REJECTED,
            'pending_image_path' => null,
            'rejected_at' => now(),
            'rejection_reason' => Str::limit(trim($reason), 255, ''),
            'approved_at' => null,
            'approved_by' => $this->actorId($actor),
        ]);

        $profile->save();

        if ($employee !== null) {
            HrAudit::record(
                (int) $employee->company_id,
                'face_enrollment_rejected',
                (int) $employee->getKey(),
                'Face ID enrollment rejected',
                ['reason' => $profile->rejection_reason],
            );
        }

        return $profile->refresh();
    }

    public function remove(Employee $employee, ?User $actor = null): void
    {
        $profile = $this->profileIfExists($employee);

        if ($profile === null) {
            return;
        }

        if ($profile->face_id) {
            try {
                $this->manager->driver()->delete($this->manager->collectionId(), [$profile->face_id]);
            } catch (FaceRecognitionException $exception) {
                // Revoking the local profile is enough to stop punches; the
                // provider face can be deleted later when credentials work.
                report($exception);
            }
        }

        $this->deletePendingImage($profile);

        $profile->fill([
            'status' => EmployeeFaceProfile::STATUS_REVOKED,
            'face_id' => null,
            'pending_image_path' => null,
        ]);

        $profile->save();
        $this->mirrorFaceId($employee, null);

        HrAudit::record(
            (int) $employee->company_id,
            'face_enrollment_revoked',
            (int) $employee->getKey(),
            'Face ID enrollment revoked',
            ['actor_id' => $this->actorId($actor)],
        );
    }

    private function profile(Employee $employee): EmployeeFaceProfile
    {
        return $this->profileIfExists($employee)
            ?? new EmployeeFaceProfile([
                'employee_id' => $employee->getKey(),
                'company_id' => $employee->company_id,
            ]);
    }

    private function profileIfExists(Employee $employee): ?EmployeeFaceProfile
    {
        return EmployeeFaceProfile::query()
            ->where('employee_id', $employee->getKey())
            ->first();
    }

    private function assertNotOtherEmployee(?FaceMatch $match, Employee $employee): void
    {
        if ($match !== null && (int) $match->externalId !== (int) $employee->getKey()) {
            throw new FaceAlreadyEnrolledException;
        }
    }

    private function storePendingImage(Employee $employee, string $imageBytes): string
    {
        $path = 'face-enrollments/' . (int) $employee->company_id
            . '/' . $employee->getKey() . '-' . Str::uuid() . '.jpg';

        Storage::disk('local')->put($path, $imageBytes);

        return $path;
    }

    private function deletePendingImage(EmployeeFaceProfile $profile): void
    {
        $path = (string) ($profile->pending_image_path ?? '');

        if ($path !== '') {
            Storage::disk('local')->delete($path);
        }

        $profile->pending_image_path = null;
    }

    private function mirrorFaceId(Employee $employee, ?string $faceId): void
    {
        $employee->forceFill(['face_image_uuid' => $faceId])->save();
    }

    private function actorId(?User $actor): ?int
    {
        $id = $actor?->getKey() ?? Auth::id();

        return $id === null ? null : (int) $id;
    }
}
