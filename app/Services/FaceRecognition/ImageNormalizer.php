<?php

namespace App\Services\FaceRecognition;

use App\Services\FaceRecognition\Exceptions\InvalidFaceImageException;

/**
 * Validates camera data URLs and turns them into provider-ready JPEG bytes.
 *
 * Re-encoding through GD strips EXIF/GPS metadata, flattens transparency and
 * caps the longest side so requests stay small on a kiosk that scans often.
 */
final class ImageNormalizer
{
    public function decodeDataUrl(string $dataUrl, string $purpose = 'scan'): string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/is', trim($dataUrl), $matches)) {
            throw InvalidFaceImageException::unsupported();
        }

        $payload = preg_replace('/\s+/', '', $matches[2]) ?? '';
        $maxBytes = (int) config('face-recognition.image.max_bytes', 6 * 1024 * 1024);

        if (strlen($payload) > (int) ceil($maxBytes * 4 / 3) + 1024) {
            throw InvalidFaceImageException::tooLarge();
        }

        $bytes = base64_decode($payload, true);

        if ($bytes === false || $bytes === '') {
            throw InvalidFaceImageException::invalidFormat();
        }

        if (strlen($bytes) > $maxBytes) {
            throw InvalidFaceImageException::tooLarge();
        }

        $size = @getimagesizefromstring($bytes);

        if ($size === false) {
            throw InvalidFaceImageException::invalidFormat();
        }

        [$width, $height] = $size;
        $minimum = (int) config('face-recognition.image.min_dimension', 80);

        if ($width < $minimum || $height < $minimum) {
            throw InvalidFaceImageException::tooSmall();
        }

        $normalized = $this->normalize($bytes, $this->maxDimension($purpose));

        if (strlen($normalized) > $maxBytes) {
            throw InvalidFaceImageException::tooLarge();
        }

        return $normalized;
    }

    private function maxDimension(string $purpose): int
    {
        return match ($purpose) {
            'enroll' => (int) config('face-recognition.image.enroll_max_dimension', 1024),
            'liveness' => (int) config('face-recognition.image.liveness_max_dimension', 480),
            default => (int) config('face-recognition.image.scan_max_dimension', 640),
        };
    }

    private function normalize(string $bytes, int $maxDimension): string
    {
        if (! function_exists('imagecreatefromstring')) {
            return $bytes;
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw InvalidFaceImageException::invalidFormat();
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1.0, $maxDimension / max(1, max($width, $height)));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($canvas === false) {
            imagedestroy($image);

            return $bytes;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $white);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        $encoded = imagejpeg($canvas, null, (int) config('face-recognition.image.jpeg_quality', 85));
        $jpeg = ob_get_clean();

        imagedestroy($image);
        imagedestroy($canvas);

        return $encoded && is_string($jpeg) && $jpeg !== '' ? $jpeg : $bytes;
    }
}
