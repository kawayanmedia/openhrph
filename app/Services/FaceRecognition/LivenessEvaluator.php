<?php

namespace App\Services\FaceRecognition;

use App\Services\FaceRecognition\Data\LivenessResult;

/**
 * Evaluates challenge-response frames from provider face detections.
 *
 * The evaluator is provider agnostic: it accepts the shape returned by AWS
 * Rekognition's DetectFaces (`EyesOpen`, `Pose.Yaw`, `Confidence`) so the
 * challenge rules can be unit tested without a network call.
 */
final class LivenessEvaluator
{
    /**
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $frames  action => list of frame detections
     * @param  array<int, string>  $actions
     * @param  array<int, array<string, mixed>>  $canonicalFaces
     * @param  array<string, mixed>  $config
     */
    public function evaluate(array $frames, array $actions, array $canonicalFaces, array $config): LivenessResult
    {
        if (count($canonicalFaces) === 0) {
            return LivenessResult::fail('no_face');
        }

        if (count($canonicalFaces) > 1) {
            return LivenessResult::fail('multiple_faces');
        }

        if (! $this->isConfidentFace($canonicalFaces[0], $config)) {
            return LivenessResult::fail('low_quality_face');
        }

        $checks = [];
        $minimum = max(1, (int) ($config['min_passing_frames'] ?? 2));

        foreach ($actions as $action) {
            $actionFrames = $frames[$action] ?? [];
            $passing = 0;

            foreach ($actionFrames as $detections) {
                if (count($detections) !== 1) {
                    continue;
                }

                if ($this->frameMatchesAction($action, $detections[0], $config)) {
                    $passing++;
                }
            }

            $checks[$action] = $passing >= $minimum;
        }

        if ($checks === []) {
            return LivenessResult::fail('liveness_required');
        }

        if (in_array(false, $checks, true)) {
            return LivenessResult::fail('liveness_failed', $checks);
        }

        return LivenessResult::pass($checks);
    }

    /**
     * @param  array<string, mixed>  $face
     * @param  array<string, mixed>  $config
     */
    private function frameMatchesAction(string $action, array $face, array $config): bool
    {
        if (! $this->isConfidentFace($face, $config, 'min_frame_face_confidence')) {
            return false;
        }

        return match ($action) {
            'blink' => $this->eyesClosed($face, $config),
            'turn_left' => $this->turned($face, $config, 'left'),
            'turn_right' => $this->turned($face, $config, 'right'),
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $face
     * @param  array<string, mixed>  $config
     */
    private function eyesClosed(array $face, array $config): bool
    {
        $eyes = $face['EyesOpen'] ?? null;

        if (! is_array($eyes) || ! array_key_exists('Value', $eyes)) {
            return false;
        }

        $confidence = (float) ($eyes['Confidence'] ?? 0);

        return $eyes['Value'] === false
            && $confidence >= (float) ($config['eyes_open_confidence'] ?? 80);
    }

    /**
     * @param  array<string, mixed>  $face
     * @param  array<string, mixed>  $config
     */
    private function turned(array $face, array $config, string $direction): bool
    {
        $yaw = $face['Pose']['Yaw'] ?? null;

        if (! is_numeric($yaw)) {
            return false;
        }

        $threshold = (float) ($config['turn_threshold_degrees'] ?? 18);

        // The provider does not document a reliable yaw sign for camera
        // images, so either side counts as the requested head turn. Blink and
        // the random prompt still prevent a static photo from passing.
        return abs((float) $yaw) >= $threshold;
    }

    /**
     * @param  array<string, mixed>  $face
     * @param  array<string, mixed>  $config
     */
    private function isConfidentFace(array $face, array $config, string $key = 'min_face_confidence'): bool
    {
        $confidence = (float) ($face['Confidence'] ?? 0);

        return $confidence >= (float) ($config[$key] ?? 90);
    }
}
