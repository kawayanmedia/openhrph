<?php

use App\Services\FaceRecognition\RekognitionDriver;

return [

    /*
    |--------------------------------------------------------------------------
    | Default switch
    |--------------------------------------------------------------------------
    |
    | Each company enables face recognition from Settings → Face Recognition.
    | This default only applies when the company has never saved the page.
    |
    */

    'enabled' => (bool) env('FACE_RECOGNITION_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    |
    | A driver turns captured images into face matches and verifies the
    | challenge-response liveness frames. Add a class here to plug in another
    | provider; it must implement the FaceRecognitionDriver contract and accept
    | a `config` array with the resolved company credentials.
    |
    */

    'driver' => env('FACE_RECOGNITION_DRIVER', 'rekognition'),

    'drivers' => [
        'rekognition' => RekognitionDriver::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Collection
    |--------------------------------------------------------------------------
    |
    | Faces are indexed per company: `<prefix>_company_<company id>`. The prefix
    | defaults to the application name and may be overridden per company.
    |
    */

    'collection_prefix' => env('FACE_RECOGNITION_COLLECTION_PREFIX', 'openhr'),

    /*
    |--------------------------------------------------------------------------
    | Matching
    |--------------------------------------------------------------------------
    |
    | Similarity (0-100) required before a face is accepted. Higher values
    | reduce false positives at the cost of more retries.
    |
    */

    'match_threshold' => (int) env('FACE_RECOGNITION_MATCH_THRESHOLD', 90),

    /*
    |--------------------------------------------------------------------------
    | Challenge-response liveness
    |--------------------------------------------------------------------------
    |
    | The browser captures a handful of frames while the employee performs the
    | prompted action. The driver verifies each action server-side, so a client
    | cannot skip the challenge. Keep `enabled` on in production.
    |
    */

    'liveness' => [
        'enabled' => (bool) env('FACE_RECOGNITION_LIVENESS', true),
        'actions' => ['blink', 'turn_left', 'turn_right'],
        'actions_per_challenge' => 2,
        'frames_per_action' => 3,
        'min_passing_frames' => 2,
        'eyes_open_confidence' => 80.0,
        'turn_threshold_degrees' => 18.0,
        'min_face_confidence' => 90.0,
        'min_frame_face_confidence' => 80.0,
    ],

    /*
    |--------------------------------------------------------------------------
    | Image handling
    |--------------------------------------------------------------------------
    |
    | Images are normalised with GD before they reach a provider: metadata is
    | stripped, the longest side is capped and the result is re-encoded as
    | JPEG. Scan and liveness frames are downscaled to keep requests small.
    |
    */

    'image' => [
        'max_bytes' => 6 * 1024 * 1024,
        'min_dimension' => 80,
        'enroll_max_dimension' => 1024,
        'scan_max_dimension' => 640,
        'liveness_max_dimension' => 480,
        'jpeg_quality' => 85,
    ],

    'challenge' => [
        'ttl' => (int) env('FACE_RECOGNITION_CHALLENGE_TTL', 120),
    ],

    'throttle' => [
        'challenge' => env('FACE_RECOGNITION_CHALLENGE_THROTTLE', '60,1'),
        'scan' => env('FACE_RECOGNITION_SCAN_THROTTLE', '30,1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | AWS Rekognition fallback credentials
    |--------------------------------------------------------------------------
    |
    | Companies normally enter their own credentials on the Face Recognition
    | settings page, where they are encrypted at rest. These environment values
    | are only a fallback for installations that share one provider account.
    |
    */

    'aws' => [
        'region' => env('AWS_REKOGNITION_REGION', env('AWS_DEFAULT_REGION', 'ap-southeast-1')),
        'access_key_id' => env('AWS_REKOGNITION_ACCESS_KEY_ID', env('AWS_ACCESS_KEY_ID')),
        'secret_access_key' => env('AWS_REKOGNITION_SECRET_ACCESS_KEY', env('AWS_SECRET_ACCESS_KEY')),
        'session_token' => env('AWS_REKOGNITION_SESSION_TOKEN', env('AWS_SESSION_TOKEN')),
        'use_default_credentials' => (bool) env('AWS_REKOGNITION_USE_DEFAULT_CREDENTIALS', false),
        'options' => [],
    ],

];
