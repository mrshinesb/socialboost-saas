<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class VisitingCardArtwork
{
    private const SIZE = ['logo' => 256, 'front' => 128, 'back' => 320];

    public static function normalize(array $images): array
    {
        $artwork = [];
        foreach ($images as $slot => $encoded) {
            $bytes = base64_decode($encoded, true);
            $info = $bytes === false ? false : @getimagesizefromstring($bytes);
            if ($info === false || $info[0] !== $info[1] ||
                $info[0] > self::SIZE[$slot] ||
                ! in_array($info['mime'], ['image/png', 'image/jpeg'], true) ||
                @imagecreatefromstring($bytes) === false) {
                throw ValidationException::withMessages([
                    "visiting_card_artwork.{$slot}" => __('Choose a valid square PNG or JPEG for this card image.'),
                ]);
            }

            $artwork[$slot] = 'data:'.$info['mime'].';base64,'.base64_encode($bytes);
        }

        return $artwork;
    }
}
