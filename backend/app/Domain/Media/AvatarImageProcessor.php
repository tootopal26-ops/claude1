<?php

namespace App\Domain\Media;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Turns an uploaded profile picture into the app's fixed square avatar: a 512×512 WebP,
 * centre-cropped (the player's own gallery/file picker already lets them frame the shot, so
 * there is no admin-style focal point to apply here — the safe, expected default for a
 * circular avatar is simply the middle of whichever side is shorter).
 *
 * Re-encoding is the point as much as resizing: the bytes that reach storage are produced
 * here from decoded pixels, so metadata, trailing data and polyglot payloads in the upload
 * never survive, and a file that merely claims to be an image fails to decode and is
 * rejected. The 1 MB limit is enforced on this re-encoded output, not the original upload —
 * at 512×512 a single quality pass is already far under it in practice, but the quality is
 * still stepped down (never the dimensions) until it is, so the limit holds even for an
 * unusually busy/noisy source image.
 */
final class AvatarImageProcessor
{
    public const SIZE = 512;

    private const MAX_SIDE = 6000;

    /** Decoded bitmaps cost 4 bytes per pixel; this keeps one upload under ~64 MB of memory. */
    private const MAX_PIXELS = 16_000_000;

    private const MAX_BYTES = 1_000_000;

    private const QUALITY_STEPS = [85, 75, 65, 55, 45];

    /**
     * @return array{bytes: string, mime: string}
     *
     * @throws ValidationException
     */
    public function process(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $info = $path === false ? false : @getimagesize($path);

        if ($info === false) {
            throw $this->invalid('That file could not be read as an image.');
        }

        [$width, $height, $type] = $info;

        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw $this->invalid('Upload a JPG, PNG or WEBP image.');
        }

        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE || $width * $height > self::MAX_PIXELS) {
            throw $this->invalid('That image is too large. Use one up to 6000×6000 pixels.');
        }

        $source = $this->decode($path, $type);

        if (! $source instanceof GdImage) {
            throw $this->invalid('That image appears to be damaged and could not be processed.');
        }

        try {
            $source = $this->applyExifOrientation($source, $path, $type);

            [$side, $cropX, $cropY] = $this->centreSquare(imagesx($source), imagesy($source));

            $canvas = imagecreatetruecolor(self::SIZE, self::SIZE);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            imagecopyresampled($canvas, $source, 0, 0, $cropX, $cropY, self::SIZE, self::SIZE, $side, $side);

            try {
                $bytes = $this->encodeUnderLimit($canvas);
            } finally {
                imagedestroy($canvas);
            }
        } finally {
            imagedestroy($source);
        }

        return ['bytes' => $bytes, 'mime' => 'image/webp'];
    }

    /** The largest centred square inside a width×height image.
     *
     * @return array{0: int, 1: int, 2: int} side, x, y
     */
    private function centreSquare(int $width, int $height): array
    {
        $side = min($width, $height);

        return [$side, intdiv($width - $side, 2), intdiv($height - $side, 2)];
    }

    /**
     * @throws ValidationException
     */
    private function encodeUnderLimit(GdImage $canvas): string
    {
        foreach (self::QUALITY_STEPS as $quality) {
            ob_start();
            imagewebp($canvas, null, $quality);
            $bytes = (string) ob_get_clean();

            if (strlen($bytes) <= self::MAX_BYTES) {
                return $bytes;
            }
        }

        throw $this->invalid('That image could not be compressed small enough. Try a simpler photo.');
    }

    private function decode(string $path, int $type): GdImage|false
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
        };
    }

    private function applyExifOrientation(GdImage $image, string $path, int $type): GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        imagedestroy($image);

        return $rotated instanceof GdImage ? $rotated : throw $this->invalid('That image could not be processed.');
    }

    private function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['avatar' => $message]);
    }
}
