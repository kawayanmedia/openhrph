<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Face\FaceController;
use App\Livewire\Admin\Support\Navigation;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Services\Attendance\FaceEnrollmentService;
use App\Services\FaceRecognition\ChallengeService;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Services\FaceRecognition\FaceScanPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class EmployeeFaceController extends FaceController
{
    public function store(
        Request $request,
        Employee $employee,
        FaceRecognitionManager $manager,
        FaceScanPayload $scans,
        FaceEnrollmentService $enrollments,
    ): JsonResponse {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);

        try {
            $payload = $scans->parse(
                $request,
                ChallengeService::PURPOSE_ADMIN_ENROLL,
                $this->companyId(),
            );

            abort_unless(
                (int) ($payload['employee_id'] ?? 0) === (int) $employee->getKey(),
                422,
                'The face challenge does not match this employee.',
            );

            $this->verifyLiveness($manager, $payload);

            $profile = $enrollments->enrollByAdmin($employee, $payload['image'], Auth::user());

            return response()->json([
                'ok' => true,
                'code' => 'approved',
                'message' => 'Face ID enrolled.',
                'status' => $profile->statusLabel(),
            ]);
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }

    public function destroy(Employee $employee, FaceEnrollmentService $enrollments): JsonResponse
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);

        try {
            $enrollments->remove($employee, Auth::user());
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }

        return response()->json([
            'ok' => true,
            'code' => 'revoked',
            'message' => 'Face ID removed for ' . $employee->fullname . '.',
        ]);
    }

    public function photo(EmployeeFaceProfile $profile): BinaryFileResponse
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);

        $path = (string) ($profile->pending_image_path ?? '');
        $disk = Storage::disk('local');

        abort_unless($path !== '' && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
