<?php

namespace App\Services\FaceRecognition\Exceptions;

class MultipleFacesException extends FaceRecognitionException
{
    public function __construct(string $message = 'More than one face was detected. Only one person may be in front of the camera.')
    {
        parent::__construct($message);
    }
}
