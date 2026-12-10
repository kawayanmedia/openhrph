<?php

use App\Services\FaceRecognition\Exceptions\InvalidFaceImageException;
use App\Services\FaceRecognition\ImageNormalizer;
use Tests\Support\FaceTestImages;

it('normalises a camera data url into jpeg bytes', function () {
    $bytes = (new ImageNormalizer)->decodeDataUrl(FaceTestImages::jpegDataUrl(), 'scan');

    expect($bytes)->not->toBe('')
        ->and(substr($bytes, 0, 2))->toBe("\xFF\xD8");
});

it('rejects unsupported data urls', function () {
    (new ImageNormalizer)->decodeDataUrl('data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==');
})->throws(InvalidFaceImageException::class);

it('rejects images that are too small', function () {
    (new ImageNormalizer)->decodeDataUrl(FaceTestImages::jpegDataUrl(40, 40), 'scan');
})->throws(InvalidFaceImageException::class);

it('rejects images larger than the configured limit', function () {
    config(['face-recognition.image.max_bytes' => 10]);

    (new ImageNormalizer)->decodeDataUrl(FaceTestImages::jpegDataUrl(), 'scan');
})->throws(InvalidFaceImageException::class);
