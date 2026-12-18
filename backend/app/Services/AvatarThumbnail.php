<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attachment;
use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * The small copy of a user's avatar that every list, select and team cell
 * embeds (production 2026-12-18: the Commesse rows embedded the original
 * photos, up to 2 MB each, 97 MB for 74 rows). It is a square WebP inlined as
 * a `data:` URI in the avatar attachment's `metadata`, so it rides on the
 * `avatar` relation the lists already load, with no file read per person.
 * The original stays on disk for the profile and the settings page.
 */
class AvatarThumbnail
{
    /** `metadata` key of the thumbnail data URI on the avatar attachment. */
    public const string METADATA_KEY = 'thumbnail';

    /** Side in pixels: the lists draw 24-32 px avatars, sharp up to a 2x screen at 24 px. */
    private const int SIZE = 48;

    /** WebP quality: a 48 px face stays recognisable well below the default 80. */
    private const int QUALITY = 60;

    /** EXIF orientations of a phone photo and the imagerotate() angle (counter-clockwise) that stands it up. */
    private const array EXIF_ROTATIONS = [3 => 180, 6 => 270, 8 => 90];

    /**
     * Generate and save the thumbnail of an avatar; false when its file is
     * missing or is not an image GD can read (the avatar then keeps no thumbnail).
     */
    public function store(Attachment $avatar): bool
    {
        // Step 1: the original binary.
        $disk = Storage::disk($avatar->disk);

        if (! $disk->exists($avatar->path)) {
            return false;
        }

        // Step 2: the small copy.
        $thumbnail = $this->fromBytes((string) $disk->get($avatar->path));

        if ($thumbnail === null) {
            return false;
        }

        // Step 3: kept on the attachment row (`metadata` is not mass assignable).
        $avatar->forceFill(['metadata' => [...($avatar->metadata ?? []), self::METADATA_KEY => $thumbnail]])->save();

        return true;
    }

    /**
     * The thumbnail of an image as a WebP `data:` URI; null when GD cannot read it.
     */
    public function fromBytes(string $bytes): ?string
    {
        $source = @imagecreatefromstring($bytes);

        if ($source === false) {
            return null;
        }

        $square = $this->centeredSquare($this->upright($source, $bytes));

        ob_start();
        $written = imagewebp($square, null, self::QUALITY);
        $webp = (string) ob_get_clean();

        return $written && $webp !== '' ? 'data:image/webp;base64,'.base64_encode($webp) : null;
    }

    /**
     * The central square of the image scaled to SIZE, keeping transparency.
     */
    private function centeredSquare(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($square, false);
        imagesavealpha($square, true);
        imagefill($square, 0, 0, imagecolorallocatealpha($square, 0, 0, 0, 127));
        imagecopyresampled($square, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);

        return $square;
    }

    /**
     * A JPEG shot by a phone stores its pixels sideways plus an EXIF
     * orientation the browser honours and GD ignores: rotate it upright.
     */
    private function upright(GdImage $image, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($bytes, "\xFF\xD8")) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $rotation = self::EXIF_ROTATIONS[(int) ($exif['Orientation'] ?? 1)] ?? null;

        if ($rotation === null) {
            return $image;
        }

        $rotated = imagerotate($image, $rotation, 0);

        return $rotated === false ? $image : $rotated;
    }
}
