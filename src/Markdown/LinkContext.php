<?php

namespace Fnp\ElSiteBuilder\Markdown;

use Closure;

/**
 * How the file being rendered resolves its links and images (set by the compiler for each file).
 *
 * @internal
 */
final class LinkContext
{
    /** @var (Closure(string): ?string)|null a link's URL → the URL to use (null: leave it) */
    public ?Closure $link = null;

    /** @var (Closure(string): ?array{url: string, srcset: ?string, width: ?int, height: ?int})|null */
    public ?Closure $image = null;
}
