<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RegistrationCaptcha
{
    public function issue(): array
    {
        $id = (string) Str::uuid();
        $answer = (string) random_int(100000, 999999);
        Cache::put("signup-captcha:$id", $answer, now()->addMinutes(10));

        $image = imagecreatetruecolor(204, 62);
        imagefill($image, 0, 0, 0xF0EEFC);
        for ($i = 0; $i < 250; $i++) {
            imagesetpixel($image, random_int(0, 203), random_int(0, 61), 0xABA3D0);
        }
        foreach (str_split($answer) as $index => $digit) {
            $glyph = imagecreatetruecolor(10, 16);
            imagefill($glyph, 0, 0, 0xF0EEFC);
            imagestring($glyph, 5, 0, 0, $digit, 0x2A2457);
            $rotated = imagerotate(imagescale($glyph, 25, 40), random_int(-12, 12), 0xF0EEFC);
            imagecopy($image, $rotated, 5 + $index * 32, random_int(4, 12), 0, 0, imagesx($rotated), imagesy($rotated));
        }
        for ($i = 0; $i < 3; $i++) {
            imageline($image, 0, random_int(0, 61), 203, random_int(0, 61), 0x948AC5);
        }
        ob_start();
        imagepng($image);
        $png = ob_get_clean();

        return ['captcha_id' => $id, 'image' => 'data:image/png;base64,'.base64_encode($png)];
    }

    public function check(string $id, string $answer): bool
    {
        return Cache::lock("signup-lock:$id", 5)->get(function () use ($id, $answer) {
            $expected = Cache::pull("signup-captcha:$id");

            return is_string($expected) && hash_equals($expected,$answer);
        }) === true;
    }
}
