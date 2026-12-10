<?php

namespace Tests\Support;

use App\Services\FaceRecognition\Contracts\FaceRecognitionDriver;
use App\Services\FaceRecognition\Data\FaceEnrollment;
use App\Services\FaceRecognition\Data\FaceMatch;
use App\Services\FaceRecognition\Data\LivenessResult;
use App\Services\FaceRecognition\Exceptions\LivenessFailedException;

class FakeFaceRecognitionDriver implements FaceRecognitionDriver
{
    public static ?FaceMatch $nextMatch = null;

    public static ?FaceEnrollment $nextEnrollment = null;

    public static ?LivenessResult $nextLiveness = null;

    /** @var array<int, string> */
    public static array $collections = [];

    /** @var array<int, array{external: string}> */
    public static array $enrolled = [];

    /** @var array<int, string> */
    public static array $deleted = [];

    /** @var array<string, mixed>|null */
    public static ?array $lastConfig = null;

    /** @var array<string, mixed> */
    public array $config = [];

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
        self::$lastConfig = $config;
    }

    public static function reset(): void
    {
        self::$nextMatch = null;
        self::$nextEnrollment = null;
        self::$nextLiveness = null;
        self::$collections = [];
        self::$enrolled = [];
        self::$deleted = [];
        self::$lastConfig = null;
    }

    public function ensureCollection(string $collectionId): void
    {
        self::$collections[] = $collectionId;
    }

    public function enroll(string $collectionId, string $externalId, string $imageBytes): FaceEnrollment
    {
        self::$enrolled[] = ['external' => $externalId];

        return self::$nextEnrollment ?? new FaceEnrollment('face-' . $externalId, 99.0, 88.0);
    }

    public function search(string $collectionId, string $imageBytes, float $threshold): ?FaceMatch
    {
        return self::$nextMatch;
    }

    public function delete(string $collectionId, array $faceIds): void
    {
        self::$deleted = array_values(array_merge(self::$deleted, $faceIds));
    }

    public function verifyLiveness(array $frames, array $actions, string $canonicalImage): LivenessResult
    {
        $result = self::$nextLiveness ?? LivenessResult::pass(array_fill_keys($actions, true));

        if (! $result->passed) {
            throw new LivenessFailedException($result);
        }

        return $result;
    }
}
