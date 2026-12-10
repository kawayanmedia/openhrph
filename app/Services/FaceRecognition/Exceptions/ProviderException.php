<?php

namespace App\Services\FaceRecognition\Exceptions;

class ProviderException extends FaceRecognitionException
{
    public static function unavailable(string $message = 'The face recognition provider is unavailable. Please try again later.'): self
    {
        return new self($message);
    }
}
