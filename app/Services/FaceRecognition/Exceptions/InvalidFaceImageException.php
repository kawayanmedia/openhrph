<?php

namespace App\Services\FaceRecognition\Exceptions;

class InvalidFaceImageException extends FaceRecognitionException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function invalidFormat(): self
    {
        return new self('invalid_image', 'The captured image could not be read. Please try again.');
    }

    public static function tooLarge(): self
    {
        return new self('image_too_large', 'The captured image is too large. Please try again.');
    }

    public static function tooSmall(): self
    {
        return new self('image_too_small', 'The captured image is too small. Move closer to the camera.');
    }

    public static function unsupported(): self
    {
        return new self('unsupported_image', 'Only JPEG, PNG or WebP camera images are supported.');
    }
}
