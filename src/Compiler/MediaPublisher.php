<?php

namespace Fnp\ElSiteBuilder\Compiler;

use GdImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Copies a file of sites/content to public/media/{hash}/{name}, and writes smaller copies of images
 * (config site.images.widths) for srcset. The hash is of the file's contents, so URLs can be cached for good
 * and an unchanged file is never processed twice.
 */
final class MediaPublisher
{
    public const RASTER = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /** @var array<string, true> hash directories used by this build */
    private array $used = [];

    /**
     * @param  list<int>  $widths
     */
    public function __construct(
        private readonly string $contentRoot,
        private readonly string $mediaPath,
        private readonly string $mediaUrl,
        private readonly array $widths = [480, 960, 1600],
        private readonly string $format = 'webp',
        private readonly int $quality = 80,
    ) {}

    /**
     * @return array{source: string, directory: string, hash: string, url: string, mime: string, size: int, width: ?int, height: ?int, variants: list<array{width: int, url: string}>}
     */
    public function publish(string $source): array
    {
        $file = $this->contentRoot.'/'.$source;
        $hash = substr(hash_file('sha256', $file), 0, 16);
        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        $name = Str::slug(pathinfo($source, PATHINFO_FILENAME)) ?: 'file';
        $directory = $this->mediaPath.'/'.$hash;
        $this->used[$hash] = true;

        [$width, $height] = $this->dimensions($file, $extension);
        $variants = [];

        if (! is_file($directory.'/.complete')) {
            File::ensureDirectoryExists($directory);
            copy($file, "{$directory}/{$name}.{$extension}");

            if (in_array($extension, self::RASTER, true) && $width !== null) {
                $this->resize($file, $extension, $directory, $name, $width, $height);
            }

            touch($directory.'/.complete');
        }

        if (in_array($extension, self::RASTER, true) && $width !== null) {
            foreach ($this->widths as $w) {
                if ($w < $width && is_file("{$directory}/{$name}-{$w}.{$this->format}")) {
                    $variants[] = ['width' => $w, 'url' => "{$this->mediaUrl}/{$hash}/{$name}-{$w}.{$this->format}"];
                }
            }
        }

        $dir = dirname($source);

        return [
            'source' => $source,
            'directory' => $dir === '.' ? '' : $dir,
            'hash' => $hash,
            'url' => "{$this->mediaUrl}/{$hash}/{$name}.{$extension}",
            'mime' => File::mimeType($file) ?: 'application/octet-stream',
            'size' => filesize($file),
            'width' => $width,
            'height' => $height,
            'variants' => $variants,
        ];
    }

    /** Remove media of files that are gone or changed. */
    public function prune(): int
    {
        $removed = 0;

        if (! is_dir($this->mediaPath)) {
            return 0;
        }

        foreach (File::directories($this->mediaPath) as $directory) {
            if (! isset($this->used[basename($directory)])) {
                File::deleteDirectory($directory);
                $removed++;
            }
        }

        return $removed;
    }

    /** @return array{0: ?int, 1: ?int} */
    private function dimensions(string $file, string $extension): array
    {
        if ($extension === 'svg') {
            $svg = (string) file_get_contents($file, length: 4096);

            if (preg_match('/viewBox="[\d.\-]+[ ,]+[\d.\-]+[ ,]+([\d.]+)[ ,]+([\d.]+)"/', $svg, $m)) {
                return [(int) round((float) $m[1]), (int) round((float) $m[2])];
            }

            return [null, null];
        }

        $size = @getimagesize($file);

        return $size === false ? [null, null] : [$size[0], $size[1]];
    }

    private function resize(string $file, string $extension, string $directory, string $name, int $width, int $height): void
    {
        if (! extension_loaded('gd')) {
            return;
        }

        $image = match ($extension) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($file),
            'png' => @imagecreatefrompng($file),
            'gif' => @imagecreatefromgif($file),
            'webp' => @imagecreatefromwebp($file),
        };

        if (! $image instanceof GdImage) {
            return;
        }

        foreach ($this->widths as $w) {
            if ($w >= $width) {
                continue;
            }

            $resized = imagescale($image, $w, (int) round($height * $w / $width), IMG_BICUBIC);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);

            match ($this->format) {
                'avif' => imageavif($resized, "{$directory}/{$name}-{$w}.avif", $this->quality),
                'jpg', 'jpeg' => imagejpeg($resized, "{$directory}/{$name}-{$w}.{$this->format}", $this->quality),
                'png' => imagepng($resized, "{$directory}/{$name}-{$w}.png"),
                default => imagewebp($resized, "{$directory}/{$name}-{$w}.webp", $this->quality),
            };
        }
    }
}
