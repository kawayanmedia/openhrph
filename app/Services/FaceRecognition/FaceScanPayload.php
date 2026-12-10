<?php

namespace App\Services\FaceRecognition;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Validates a face capture request and normalises every image once.
 */
final class FaceScanPayload
{
    public function __construct(
        private readonly ChallengeService $challenges,
        private readonly ImageNormalizer $images,
    ) {}

    /**
     * @return array{
     *     actions: array<int, string>,
     *     frames: array<string, array<int, string>>,
     *     image: string,
     *     employee_id: int|null
     * }
     */
    public function parse(Request $request, string $purpose, int $companyId): array
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
            'frames' => ['nullable', 'array'],
            'image' => ['required', 'string'],
        ]);

        try {
            $challenge = $this->challenges->verify($validated['token'], $purpose, $companyId);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['token' => $exception->getMessage()]);
        }

        $actions = $challenge['actions'];
        $frames = [];

        if ($actions !== []) {
            $request->validate([
                'frames' => ['required', 'array'],
                'frames.*' => ['required', 'array', 'min:1', 'max:6'],
                'frames.*.*' => ['required', 'string'],
            ]);

            $provided = (array) ($validated['frames'] ?? []);

            foreach ($actions as $action) {
                if (! isset($provided[$action]) || ! is_array($provided[$action]) || $provided[$action] === []) {
                    throw ValidationException::withMessages([
                        'frames' => 'The liveness frames for [' . $action . '] are missing. Please try again.',
                    ]);
                }

                $frames[$action] = array_map(
                    fn (mixed $frame): string => $this->images->decodeDataUrl((string) $frame, 'liveness'),
                    array_values($provided[$action]),
                );
            }
        }

        $imagePurpose = str_ends_with($purpose, 'enroll') ? 'enroll' : 'scan';

        return [
            'actions' => $actions,
            'frames' => $frames,
            'image' => $this->images->decodeDataUrl($validated['image'], $imagePurpose),
            'employee_id' => $challenge['employee_id'],
        ];
    }
}
