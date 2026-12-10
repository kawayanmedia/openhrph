<?php

namespace App\Services\FaceRecognition\Exceptions;

class NotConfiguredException extends FaceRecognitionException
{
    public static function disabled(): self
    {
        return new self('Face recognition is not enabled for this company.');
    }

    public static function missingCredentials(): self
    {
        return new self('Face recognition credentials are not configured for this company.');
    }

    public static function missingDriver(string $driver): self
    {
        return new self('The face recognition driver [' . $driver . '] is not registered.');
    }
}
