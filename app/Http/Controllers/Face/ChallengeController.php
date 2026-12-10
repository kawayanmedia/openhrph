<?php

namespace App\Http\Controllers\Face;

use App\Livewire\Admin\Support\Navigation;
use App\Models\Employee;
use App\Services\FaceRecognition\ChallengeService;
use App\Services\FaceRecognition\Exceptions\NotConfiguredException;
use App\Services\FaceRecognition\FaceRecognitionManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ChallengeController extends FaceController
{
    public function admin(
        Request $request,
        FaceRecognitionManager $manager,
        ChallengeService $challenges,
    ): JsonResponse {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);

        try {
            return $this->issue($manager, $challenges, ChallengeService::PURPOSE_KIOSK);
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }

    public function employee(
        Employee $employee,
        FaceRecognitionManager $manager,
        ChallengeService $challenges,
    ): JsonResponse {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);

        try {
            return $this->issue(
                $manager,
                $challenges,
                ChallengeService::PURPOSE_ADMIN_ENROLL,
                (int) $employee->getKey(),
            );
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }

    public function portal(
        Request $request,
        FaceRecognitionManager $manager,
        ChallengeService $challenges,
    ): JsonResponse {
        $user = Auth::guard('portal')->user();
        $employee = $user?->employee;

        abort_unless($employee !== null, 403);

        $purpose = (string) $request->validate([
            'purpose' => ['required', 'in:punch,enroll'],
        ])['purpose'];

        try {
            return $this->issue(
                $manager,
                $challenges,
                $purpose === 'enroll'
                    ? ChallengeService::PURPOSE_SELF_ENROLL
                    : ChallengeService::PURPOSE_SELF_PUNCH,
                (int) $employee->getKey(),
            );
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }

    private function issue(
        FaceRecognitionManager $manager,
        ChallengeService $challenges,
        string $purpose,
        ?int $employeeId = null,
    ): JsonResponse {
        if (! $manager->isEnabled()) {
            throw NotConfiguredException::disabled();
        }

        return $this->challengeResponse(
            $challenges->issue($purpose, $this->companyId(), $employeeId),
        );
    }
}
