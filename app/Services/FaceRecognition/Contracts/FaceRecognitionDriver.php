<?php

namespace App\Services\FaceRecognition\Contracts;

use App\Services\FaceRecognition\Data\FaceEnrollment;
use App\Services\FaceRecognition\Data\FaceMatch;
use App\Services\FaceRecognition\Data\LivenessResult;

interface FaceRecognitionDriver
{
    /**
     * Create the provider collection when it does not exist yet.
     */
    public function ensureCollection(string $collectionId): void;

    /**
     * Index one face for an employee and return the provider identifiers.
     */
    public function enroll(string $collectionId, string $externalId, string $imageBytes): FaceEnrollment;

    /**
     * Find the closest enrolled face above the similarity threshold.
     */
    public function search(string $collectionId, string $imageBytes, float $threshold): ?FaceMatch;

    /**
     * Delete enrolled faces by provider face id.
     *
     * @param  array<int, string>  $faceIds
     */
    public function delete(string $collectionId, array $faceIds): void;

    /**
     * Verify the captured challenge-response frames.
     *
     * @param  array<string, array<int, string>>  $frames  action key => JPEG bytes
     * @param  array<int, string>  $actions
     */
    public function verifyLiveness(array $frames, array $actions, string $canonicalImage): LivenessResult;
}
