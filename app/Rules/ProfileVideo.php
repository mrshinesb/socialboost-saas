<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\Process;

class ProfileVideo implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value->getSize() > 5_000_000) {
            $fail('Your video must be 5 MB or smaller.');

            return;
        }

        $binary = config('media.ffprobe') ?: (glob(base_path('node_modules/@ffprobe-installer/*/ffprobe'))[0] ?? 'ffprobe');
        $probe = new Process([$binary, '-v', 'error', '-protocol_whitelist', 'file', '-f', 'mov',
            '-show_entries', 'stream=codec_type,codec_name,duration,width,height:format=duration',
            '-of', 'json', $value->getRealPath()]);
        try {
            $probe->setTimeout(8)->run();
        } catch (RuntimeException $exception) {
            $fail('Video checking is unavailable. Try again later.');

            return;
        }
        $info = json_decode($probe->getOutput(), true);
        $duration = $info['format']['duration'] ?? null;
        $video = collect($info['streams'] ?? [])->firstWhere('codec_type', 'video');
        if (! $probe->isSuccessful() || ! is_numeric($duration) || $duration <= 0 || $duration > 5
            || ! $video || $video['codec_name'] !== 'h264' || ! is_numeric($video['duration'] ?? null)
            || $video['duration'] <= 0 || $video['duration'] > 5 || empty($video['width']) || empty($video['height'])) {
            $fail('Choose a playable H.264 MP4 video up to 5 seconds long.');
        }
    }
}
