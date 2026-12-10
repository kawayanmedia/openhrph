<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Face\FaceController;
use App\Livewire\Admin\Support\Navigation;
use App\Services\Attendance\FaceAttendanceService;
use App\Services\FaceRecognition\ChallengeService;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Services\FaceRecognition\FaceScanPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class FaceKioskScanController extends FaceController
{
    public function __invoke(
        Request $request,
        FaceRecognitionManager $manager,
        FaceScanPayload $scans,
        FaceAttendanceService $attendance,
    ): JsonResponse {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);

        try {
            $payload = $scans->parse(
                $request,
                ChallengeService::PURPOSE_KIOSK,
                $this->companyId(),
            );

            $this->verifyLiveness($manager, $payload);

            return $this->punchResponse(
                $attendance->record($payload['image'], 'face_kiosk'),
            );
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }
}
