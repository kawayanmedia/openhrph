<?php

namespace App\Services\FaceRecognition\Data;

final readonly class FaceMatch
{
    public function __construct(
        public string $faceId,
        public string $externalId,
        public float $similarity,
    ) {}
}
