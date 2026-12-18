<?php

namespace Fnp\ElSiteBuilder\Compiler;

use RuntimeException;

/** A source file that can't be compiled. The build stops and the live database is left as it was. */
class InvalidContentException extends RuntimeException
{
    public function __construct(public readonly string $source, string $reason)
    {
        parent::__construct("{$source}: {$reason}");
    }
}
