<?php

namespace App\Services\FaceRecognition\Data;

final readonly class LivenessResult
{
    /**
     * @param  array<string, bool>  $checks
     */
    public function __construct(
        public bool $passed,
        public array $checks = [],
        public ?string $reason = null,
    ) {}

    /**
     * @param  array<string, bool>  $checks
     */
    public static function pass(array $checks = []): self
    {
        return new self(true, $checks);
    }

    /**
     * @param  array<string, bool>  $checks
     */
    public static function fail(string $reason, array $checks = []): self
    {
        return new self(false, $checks, $reason);
    }
}
