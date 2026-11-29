<?php

namespace App\Services;

use finfo;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ImageUploadService
{
    /** Proteksyon laban sa decompression bomb (GD ay naglo-load ng buong bitmap sa memory). */
    private const MAX_PIXELS = 50_000_000;

    /**
     * Tunay na MIME (finfo), valid na imahe (getimagesize), at size. Hindi pinagkakatiwalaan ang client extension.
     *
     * @throws ValidationException
     */
    public function validate(UploadedFile $file): void
    {
        $this->inspect($file);
    }

    /**
     * Re-encode gamit ang GD (inaalis ang EXIF at embedded payload), random filename, sa public disk.
     *
     * @throws ValidationException
     */
    public function store(UploadedFile $file, string $dir): string
    {
        if (preg_match('/^[a-z0-9_-]+(\/[a-z0-9_-]+)*$/', $dir) !== 1) {
            throw new InvalidArgumentException('Invalid upload directory.');
        }

        ['mime' => $mime, 'path' => $path] = $this->inspect($file);

        $image = $mime === 'image/png' ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);

        if (! $image instanceof GdImage) {
            $this->fail('The image could not be processed.');
        }

        if ($mime === 'image/jpeg') {
            $image = $this->applyExifOrientation($image, $path);
        } else {
            if (! imageistruecolor($image)) {
                imagepalettetotruecolor($image);
            }
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();
        $encoded = $mime === 'image/png' ? imagepng($image, null, 6) : imagejpeg($image, null, 85);
        $bytes = (string) ob_get_clean();

        if (! $encoded || $bytes === '') {
            $this->fail('The image could not be processed.');
        }

        $relative = trim($dir, '/').'/'.Str::uuid()->toString().($mime === 'image/png' ? '.png' : '.jpg');

        if (! Storage::disk('public')->put($relative, $bytes)) {
            $this->fail('The image could not be saved.');
        }

        return $relative;
    }

    /**
     * Hindi buburahin ang default image.
     */
    public function delete(?string $path): void
    {
        if ($path === null || $path === '' || str_contains($path, '..')) {
            return;
        }

        if (in_array($path, array_values((array) config('parish.default_images')), true)) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * @return array{mime: string, path: string}
     *
     * @throws ValidationException
     */
    private function inspect(UploadedFile $file): array
    {
        $max_mb = (int) config('parish.upload.max_file_mb');
        $allowed = (array) config('parish.upload.allowed_mimes');

        if (! $file->isValid()) {
            $this->fail('The image failed to upload, please try again.');
        }

        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            $this->fail('The image failed to upload, please try again.');
        }

        $size = filesize($path);

        if ($size === false || $size === 0 || $size > $max_mb * 1024 * 1024) {
            $this->fail("The image must not be larger than {$max_mb} MB.");
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        if ($mime === false || ! in_array($mime, $allowed, true)) {
            $this->fail('The image must be a valid JPEG or PNG file.');
        }

        $info = @getimagesize($path);

        if (
            $info === false
            || ($info['mime'] ?? null) !== $mime
            || $info[0] < 1
            || $info[1] < 1
            || $info[0] * $info[1] > self::MAX_PIXELS
        ) {
            $this->fail('The image must be a valid JPEG or PNG file.');
        }

        return ['mime' => $mime, 'path' => $path];
    }

    private function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}