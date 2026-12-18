<?php

namespace Fnp\ElSiteBuilder\Tests\Unit;

use Fnp\ElSiteBuilder\Markdown\Embeds;
use Fnp\ElSiteBuilder\Tests\TestCase;
use InvalidArgumentException;

class EmbedsTest extends TestCase
{
    public function test_extracts_components_and_attributes(): void
    {
        [$markdown, $embeds] = Embeds::extract("Intro\n\n<livewire:collection path=\"news\" :limit=\"3\" show-dates :where='{\"a\": [1, 2]}' />\n");

        $this->assertStringContainsString('<div data-embed="0" data-component="collection"></div>', $markdown);
        $this->assertSame([[
            'name' => 'collection',
            'params' => ['path' => 'news', 'limit' => 3, 'showDates' => true, 'where' => ['a' => [1, 2]]],
        ]], $embeds);
    }

    public function test_ignores_code_blocks(): void
    {
        [, $embeds] = Embeds::extract("```\n<livewire:collection />\n```\n\n    <livewire:collection />\n");

        $this->assertSame([], $embeds);
    }

    public function test_unknown_components_are_errors(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('unknown embed <livewire:missing>');

        Embeds::extract('<livewire:missing />');
    }

    public function test_malformed_tags_are_errors(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('malformed embed');

        Embeds::extract('<livewire:collection path=news />');
    }

    public function test_invalid_json_is_an_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Embeds::extract('<livewire:collection :limit="three" />');
    }
}
