<?php

namespace Fnp\ElSiteBuilder\Models;

/**
 * A file of sites/content, published under public/media/{hash}/.
 *
 * @property string $source
 * @property string $directory
 * @property string $url
 * @property string $mime
 * @property ?int $width
 * @property ?int $height
 * @property list<array{width: int, url: string}> $variants
 * @property array<string, mixed> $meta
 */
class Asset extends SiteModel
{
    protected $primaryKey = 'source';

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['variants' => 'array', 'meta' => 'array'];
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    public function srcset(): ?string
    {
        if ($this->variants === []) {
            return null;
        }

        $set = array_map(fn (array $v) => $v['url'].' '.$v['width'].'w', $this->variants);

        if ($this->width !== null) {
            $set[] = $this->url.' '.$this->width.'w';
        }

        return implode(', ', $set);
    }

    public function alt(): string
    {
        return (string) ($this->meta['alt'] ?? str(pathinfo($this->source, PATHINFO_FILENAME))->headline());
    }
}
