<?php

namespace Fnp\ElSiteBuilder\Markdown;

final readonly class RenderedMarkdown
{
    /**
     * @param  list<array{level: int, id: string, text: string}>  $toc
     * @param  list<array{name: string, params: array<string, mixed>}>  $embeds
     */
    public function __construct(
        public string $html,
        public string $text,
        public array $toc,
        public array $embeds,
    ) {}
}
