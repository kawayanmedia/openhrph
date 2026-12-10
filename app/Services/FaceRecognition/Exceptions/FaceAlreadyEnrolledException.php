<?php

namespace App\Services\FaceRecognition\Exceptions;

class FaceAlreadyEnrolledException extends FaceRecognitionException
{
    public function __construct(string $message = 'This face is already enrolled to another employee.')
    {
        parent::__construct($message);
    }
}
