<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class Branding
{
    private const ICON = 'branding/favicon.png';

    public function customized(): bool
    {
        return Storage::disk('local')->exists(self::ICON);
    }

    public function path(): string
    {
        return $this->customized() ? Storage::disk('local')->path(self::ICON) : public_path('cloudfolio-icon.png');
    }

    public function url(): string
    {
        return route('branding.icon', ['v' => substr(sha1_file($this->path()), 0, 12)]);
    }

    public function save(UploadedFile $file): void
    {
        $source = @imagecreatefromstring($file->get());
        if (! $source) {
            throw ValidationException::withMessages(['favicon' => 'Choose a readable PNG or JPEG image.']);
        }

        $size = min(512, imagesx($source));
        $icon = imagecreatetruecolor($size, $size);
        imagealphablending($icon, false);
        imagesavealpha($icon, true);
        imagecopyresampled($icon, $source, 0, 0, 0, 0, $size, $size, imagesx($source), imagesy($source));
        ob_start();
        imagepng($icon);
        $png = ob_get_clean();

        $path = Storage::disk('local')->path(self::ICON);
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, $png);
    }

    public function reset(): void
    {
        Storage::disk('local')->delete(self::ICON);
    }
}
