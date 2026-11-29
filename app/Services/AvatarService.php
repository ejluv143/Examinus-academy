<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Profile photos. The upload is decoded and redrawn as a 256 x 256 JPEG, so whatever the person sent (metadata, a script hidden in
 * an image, a huge file) never reaches the disk. Photos live on the private disk and are served by AvatarController.
 */
class AvatarService
{
    public const SIZE = 256;

    public const MAX_KB = 5120;

    public const MAX_PIXELS = 36_000_000;   // refuse absurdly large images before decoding them in memory

    /** The image types this server can decode. */
    public static function types(): array
    {
        $types = ['jpg', 'jpeg', 'png', 'gif'];
        if (function_exists('imagecreatefromwebp')) {
            $types[] = 'webp';
        }

        return $types;
    }

    public function store(User $user, UploadedFile $file): string
    {
        $path = $file->getRealPath();
        $info = $path ? @getimagesize($path) : false;
        $mime = $info['mime'] ?? '';

        if (! $info || ! in_array($mime, ['image/jpeg', 'image/png', 'image/gif'] + (function_exists('imagecreatefromwebp') ? [3 => 'image/webp'] : []), true)) {
            throw new RuleViolation('Choose a '.strtoupper(implode(', ', array_unique(array_map(fn ($t) => $t === 'jpeg' ? 'jpg' : $t, self::types())))).' picture.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuleViolation('That picture is too large. Choose one under 36 megapixels.');
        }
        if ($info[0] < 64 || $info[1] < 64) {
            throw new RuleViolation('That picture is too small. Use one at least 64 x 64 pixels.');
        }

        $bytes = (string) file_get_contents($path);
        $source = @imagecreatefromstring($bytes);
        if (! $source) {
            throw new RuleViolation('That file could not be read as a picture. Try another one.');
        }

        if ($mime === 'image/jpeg') {
            $source = $this->orient($source, $this->exifOrientation($bytes));
        }

        $out = $this->squareThumbnail($source, self::SIZE);
        ob_start();
        imagejpeg($out, null, 86);
        $jpeg = (string) ob_get_clean();

        $name = 'avatars/'.$user->id.'-'.Str::random(12).'.jpg';
        Storage::disk('local')->put($name, $jpeg);

        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => $name])->save();
        if ($old && $old !== $name) {
            Storage::disk('local')->delete($old);
        }

        Event::record('user.photo_changed', $user, $user, null, ['removed' => false]);

        return $name;
    }

    public function remove(User $user): void
    {
        if (! $user->avatar_path) {
            return;
        }

        Storage::disk('local')->delete($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        Event::record('user.photo_changed', $user, $user, null, ['removed' => true]);
    }

    /** The middle square of the picture, scaled to $size, on white (so a see-through PNG does not turn black). */
    private function squareThumbnail(\GdImage $source, int $size): \GdImage
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $side = min($w, $h);
        $out = imagecreatetruecolor($size, $size);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $source, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);

        return $out;
    }

    /** Phones store the picture sideways and note how to turn it in the EXIF data (the exif extension is not always installed). */
    public function exifOrientation(string $jpeg): int
    {
        if (strlen($jpeg) < 12 || substr($jpeg, 0, 2) !== "\xFF\xD8") {
            return 1;
        }

        $pos = 2;
        $len = strlen($jpeg);
        while ($pos + 4 < $len && $jpeg[$pos] === "\xFF") {
            $marker = ord($jpeg[$pos + 1]);
            $size = unpack('n', substr($jpeg, $pos + 2, 2))[1];
            if ($marker === 0xE1 && substr($jpeg, $pos + 4, 6) === "Exif\0\0") {
                $tiff = substr($jpeg, $pos + 10, $size - 8);

                return $this->tiffOrientation($tiff);
            }
            if ($marker === 0xDA) {
                break;
            }
            $pos += 2 + $size;
        }

        return 1;
    }

    private function tiffOrientation(string $tiff): int
    {
        if (strlen($tiff) < 14) {
            return 1;
        }
        $little = substr($tiff, 0, 2) === 'II';
        $short = fn (int $at) => unpack($little ? 'v' : 'n', substr($tiff, $at, 2))[1] ?? 0;
        $long = fn (int $at) => unpack($little ? 'V' : 'N', substr($tiff, $at, 4))[1] ?? 0;

        $ifd = $long(4);
        if ($ifd + 2 > strlen($tiff)) {
            return 1;
        }
        $count = $short($ifd);
        for ($i = 0; $i < $count; $i++) {
            $entry = $ifd + 2 + $i * 12;
            if ($entry + 12 > strlen($tiff)) {
                break;
            }
            if ($short($entry) === 0x0112) {
                $value = $short($entry + 8);

                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }

    private function orient(\GdImage $image, int $orientation): \GdImage
    {
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($rotated, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        return $rotated ?: $image;
    }
}
