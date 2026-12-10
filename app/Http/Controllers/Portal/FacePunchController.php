<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Face\FaceController;
use App\Services\Attendance\FaceAttendanceService;
use App\Services\FaceRecognition\ChallengeService;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Services\FaceRecognition\FaceScanPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class FacePunchController extends FaceController
{
    public function __invoke(
        Request $request,
        FaceRecognitionManager $manager,
        FaceScanPayload $scans,
        FaceAttendanceService $attendance,
    ): JsonResponse {
        $user = Auth::guard('portal')->user();
        $employee = $user?->employee;

        abort_unless($employee !== null, 403);

        try {
            $payload = $scans->parse(
                $request,
                ChallengeService::PURPOSE_SELF_PUNCH,
                $this->companyId(),
            );

            abort_unless(
                (int) ($payload['employee_id'] ?? 0) === (int) $employee->getKey(),
                422,
                'The face challenge does not match your account.',
            );

            $this->verifyLiveness($manager, $payload);

            return $this->punchResponse(
                $attendance->record($payload['image'], 'face_portal', $employee),
            );
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }
}
