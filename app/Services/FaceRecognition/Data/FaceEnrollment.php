<?php

namespace App\Services\FaceRecognition\Data;

final readonly class FaceEnrollment
{
    public function __construct(
        public string $faceId,
        public float $confidence,
        public float $quality,
    ) {}
}
