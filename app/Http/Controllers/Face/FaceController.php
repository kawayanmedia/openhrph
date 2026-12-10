<?php

namespace App\Http\Controllers\Face;

use App\Http\Controllers\Controller;
use App\Services\Attendance\FacePunchResult;
use App\Services\FaceRecognition\Exceptions\FaceAlreadyEnrolledException;
use App\Services\FaceRecognition\Exceptions\FaceRecognitionException;
use App\Services\FaceRecognition\Exceptions\InvalidFaceImageException;
use App\Services\FaceRecognition\Exceptions\LivenessFailedException;
use App\Services\FaceRecognition\Exceptions\MultipleFacesException;
use App\Services\FaceRecognition\Exceptions\NoFaceDetectedException;
use App\Services\FaceRecognition\Exceptions\NotConfiguredException;
use App\Services\FaceRecognition\Exceptions\ProviderException;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

abstract class FaceController extends Controller
{
    /**
     * @param  array{token: string, actions: array<int, string>, expires_in: int}  $challenge
     */
    protected function challengeResponse(array $challenge): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'token' => $challenge['token'],
            'actions' => array_map(
                fn (string $action): array => ['key' => $action, 'prompt' => $this->promptFor($action)],
                $challenge['actions'],
            ),
            'expires_in' => $challenge['expires_in'],
        ]);
    }

    protected function companyId(): int
    {
        $companyId = app(TenantContext::class)->id();

        abort_unless($companyId !== null, 422, 'No company is selected.');

        return (int) $companyId;
    }

    /**
     * @param  array{actions: array<int, string>, frames: array<string, array<int, string>>, image: string}  $payload
     */
    protected function verifyLiveness(FaceRecognitionManager $manager, array $payload): void
    {
        if ($payload['actions'] === []) {
            return;
        }

        $manager->driver()->verifyLiveness(
            $payload['frames'],
            $payload['actions'],
            $payload['image'],
        );
    }

    protected function punchResponse(FacePunchResult $result): JsonResponse
    {
        return response()->json($result->toArray());
    }

    protected function errorResponse(Throwable $exception): JsonResponse
    {
        if ($exception instanceof ValidationException) {
            throw $exception;
        }

        if ($exception instanceof HttpExceptionInterface) {
            throw $exception;
        }

        return match (true) {
            $exception instanceof NotConfiguredException => $this->jsonError(
                'not_configured',
                'Face recognition is not configured for this company.',
                422,
            ),
            $exception instanceof InvalidFaceImageException => $this->jsonError(
                $exception->reason,
                $exception->getMessage(),
                422,
            ),
            $exception instanceof NoFaceDetectedException => $this->jsonError(
                'no_face',
                $exception->getMessage(),
                422,
            ),
            $exception instanceof MultipleFacesException => $this->jsonError(
                'multiple_faces',
                $exception->getMessage(),
                422,
            ),
            $exception instanceof LivenessFailedException => $this->jsonError(
                'liveness_failed',
                'The liveness check did not pass. Follow the prompts and try again.',
                422,
            ),
            $exception instanceof FaceAlreadyEnrolledException => $this->jsonError(
                'face_in_use',
                $exception->getMessage(),
                422,
            ),
            $exception instanceof ProviderException => $this->jsonError(
                'provider_error',
                $exception->getMessage(),
                503,
            ),
            $exception instanceof FaceRecognitionException => $this->jsonError(
                'face_error',
                $exception->getMessage(),
                422,
            ),
            default => $this->jsonError(
                'server_error',
                'The face check could not be completed. Please try again.',
                500,
            ),
        };
    }

    private function jsonError(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'code' => $code,
            'message' => $message,
        ], $status);
    }

    private function promptFor(string $action): string
    {
        return match ($action) {
            'blink' => 'Close your eyes and hold for a moment.',
            'turn_left' => 'Slowly turn your head to your left and hold.',
            'turn_right' => 'Slowly turn your head to your right and hold.',
            default => 'Follow the on-screen instruction.',
        };
    }
}
