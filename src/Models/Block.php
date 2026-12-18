<?php

namespace Fnp\ElSiteBuilder\Models;

/**
 * @property string $key
 * @property string $html
 * @property list<array{name: string, params: array<string, mixed>}> $embeds
 * @property array<string, mixed> $meta
 */
class Block extends SiteModel
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['embeds' => 'array', 'meta' => 'array'];
    }
}
