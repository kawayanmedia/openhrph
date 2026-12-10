<?php

namespace App\Services\FaceRecognition\Exceptions;

use App\Services\FaceRecognition\Data\LivenessResult;

class LivenessFailedException extends FaceRecognitionException
{
    public function __construct(public readonly LivenessResult $result)
    {
        parent::__construct($result->reason ?? 'The liveness check did not pass.');
    }
}
