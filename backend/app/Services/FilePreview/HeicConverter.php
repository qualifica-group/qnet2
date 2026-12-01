<?php

declare(strict_types=1);

namespace App\Services\FilePreview;

use Imagick;
use Throwable;

/**
 * Converts a HEIC/HEIF photo to JPEG for the preview (spec 0437, D-3), as the DocumentiOk backoffice does: Imagick when
 * it is built with HEIC support, GD as a fallback.
 */
class HeicConverter
{
    private const int JPEG_QUALITY = 90;

    /**
     * @throws UnreadableDocumentException when neither Imagick nor GD can read the photo
     */
    public function toJpeg(string $bytes): string
    {
        $jpeg = $this->withImagick($bytes) ?? $this->withGd($bytes);
        if ($jpeg === null || $jpeg === '') {
            throw new UnreadableDocumentException('HEIC conversion not available.');
        }

        return $jpeg;
    }

    protected function withImagick(string $bytes): ?string
    {
        if (! class_exists(Imagick::class)) {
            return null;
        }

        try {
            $image = new Imagick;
            $image->readImageBlob($bytes);
            $image->setImageFormat('jpeg');
            $image->setImageCompressionQuality(self::JPEG_QUALITY);
            $jpeg = $image->getImageBlob();
            $image->clear();

            return $jpeg;
        } catch (Throwable) {
            return null;
        }
    }

    protected function withGd(string $bytes): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            return null;
        }

        ob_start();
        $ok = imagejpeg($image, null, self::JPEG_QUALITY);
        $jpeg = ob_get_clean();

        return $ok && is_string($jpeg) ? $jpeg : null;
    }
}
