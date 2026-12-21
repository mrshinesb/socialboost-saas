<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\Process;

class ProfileVideo
{
    // Force a known demuxer instead of allowing playlists or arbitrary input protocols.
    private const FORMATS = [
        'mp4' => 'mov', 'mov' => 'mov', 'm4v' => 'mov', '3gp' => 'mov', '3g2' => 'mov',
        'gif' => 'gif', 'webm' => 'matroska', 'mkv' => 'matroska', 'avi' => 'avi',
        'wmv' => 'asf', 'flv' => 'flv', 'ogv' => 'ogg', 'mpg' => 'mpeg', 'mpeg' => 'mpeg',
        'ts' => 'mpegts', 'mts' => 'mpegts', 'm2ts' => 'mpegts',
    ];

    public static function extensions(): array
    {
        return array_keys(self::FORMATS);
    }

    public static function binary(string $tool): string
    {
        return config("media.$tool") ?: (glob(base_path("node_modules/@$tool-installer/*/$tool"))[0] ?? $tool);
    }

    public function store(UploadedFile $upload): string
    {
        $format = self::FORMATS[strtolower($upload->getClientOriginalExtension())] ?? null;
        if (! $format || $upload->getSize() > 5_000_000) {
            $this->reject();
        }

        $input = ['-v', 'error', '-protocol_whitelist', 'file', '-f', $format, '-i', $upload->getRealPath()];
        $probe = new Process([self::binary('ffprobe'), ...$input, '-select_streams', 'V:0',
            '-show_entries', 'stream=duration,width,height:format=duration', '-of', 'json']);
        $this->run($probe, 8);
        $info = json_decode($probe->getOutput(), true);
        $video = $info['streams'][0] ?? [];
        $duration = $info['format']['duration'] ?? $video['duration'] ?? null;
        if (! is_numeric($duration) || $duration <= 0 || $duration > 5 || ($video['duration'] ?? 0) > 5
            || empty($video['width']) || empty($video['height']) || $video['width'] > 4096 || $video['height'] > 4096) {
            $this->reject();
        }

        $path = 'reels/'.Str::uuid().'.mp4';
        $disk = Storage::disk('local');
        $disk->makeDirectory('reels');
        $process = new Process([self::binary('ffmpeg'), '-nostdin', '-xerror', '-abort_on', 'empty_output', '-threads', '2', ...$input,
            '-map', '0:V:0', '-map', '0:a:0?', '-map_metadata', '-1', '-map_chapters', '-1',
            '-t', '5', '-vf', "scale='min(1920,iw)':'min(1920,ih)':force_original_aspect_ratio=decrease,pad=ceil(iw/2)*2:ceil(ih/2)*2,fps=30",
            '-c:v', 'libx264', '-threads', '2', '-preset', 'veryfast', '-pix_fmt', 'yuv420p',
            '-maxrate', '5M', '-bufsize', '5M', '-c:a', 'aac', '-ac', '2', '-b:a', '128k',
            '-movflags', '+faststart', $disk->path($path)]);
        try {
            $this->run($process, 25);
            if (! $disk->exists($path) || ! $disk->size($path) || $disk->size($path) > 5_000_000) {
                $this->reject();
            }
        } catch (\Throwable $error) {
            $disk->delete($path);
            throw $error;
        }

        return $path;
    }

    private function run(Process $process, int $timeout): void
    {
        try {
            $process->setTimeout($timeout)->run();
        } catch (RuntimeException $exception) {
            $this->reject();
        }

        if (! $process->isSuccessful()) {
            $this->reject();
        }
    }

    private function reject(): never
    {
        throw ValidationException::withMessages(['video' => __('Choose a playable video or GIF up to 5 seconds and 5 MB.')]);
    }
}
