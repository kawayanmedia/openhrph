<?php

namespace Tests\Support;

class FaceTestImages
{
    public static function jpegDataUrl(int $width = 320, int $height = 240): string
    {
        $image = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($image, 240, 240, 240);
        imagefilledrectangle($image, 0, 0, $width, $height, $white);
        $skin = imagecolorallocate($image, 210, 170, 140);
        imagefilledellipse($image, (int) ($width / 2), (int) ($height / 2), (int) ($width / 3), (int) ($height / 3), $skin);

        ob_start();
        imagejpeg($image, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($image);

        return 'data:image/jpeg;base64,' . base64_encode((string) $bytes);
    }
}
