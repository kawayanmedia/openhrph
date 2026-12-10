<?php

namespace App\Services\FaceRecognition\Exceptions;

class NoFaceDetectedException extends FaceRecognitionException
{
    public function __construct(string $message = 'No face was detected in the captured image.')
    {
        parent::__construct($message);
    }
}
