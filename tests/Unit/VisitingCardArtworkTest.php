<?php

namespace Tests\Unit;

use App\Support\VisitingCardArtwork;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VisitingCardArtworkTest extends TestCase
{
    public function test_it_normalizes_a_square_png_and_allows_reset(): void
    {
        $encoded = $this->png(32, 32);

        $this->assertSame(
            ['front' => 'data:image/png;base64,'.$encoded],
            VisitingCardArtwork::normalize(['front' => $encoded]),
        );
        $this->assertSame([], VisitingCardArtwork::normalize([]));
    }

    public function test_it_rejects_an_image_that_does_not_fit_the_slot(): void
    {
        $this->expectException(ValidationException::class);

        VisitingCardArtwork::normalize(['front' => $this->png(129, 129)]);
    }

    public function test_it_rejects_non_image_payloads(): void
    {
        $this->expectException(ValidationException::class);

        VisitingCardArtwork::normalize(['back' => base64_encode('not an image')]);
    }

    private function png(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);

        return base64_encode(ob_get_clean());
    }
}
