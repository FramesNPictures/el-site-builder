<?php

namespace Fnp\ElSiteBuilder\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class ContactFormSubmitted
{
    use Dispatchable;

    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $message,
        public readonly string $page,
    ) {}
}
