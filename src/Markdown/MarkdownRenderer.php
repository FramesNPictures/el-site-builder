<?php

namespace Fnp\ElSiteBuilder\Markdown;

use Closure;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\DescriptionList\DescriptionListExtension;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\SmartPunct\SmartPunctExtension;
use League\CommonMark\MarkdownConverter;
use Tempest\Highlight\CommonMark\HighlightExtension;

/**
 * Markdown → HTML, plain text (for search), a table of contents and the embedded components.
 *
 * GitHub-flavoured markdown, footnotes, definition lists, {.class #id} attributes, smart punctuation,
 * highlighted code blocks, and ids on every heading. Raw HTML is allowed: content is written by the
 * site's authors.
 */
final class MarkdownRenderer
{
    private MarkdownConverter $converter;

    private LinkContext $context;

    public function __construct(?string $host = null)
    {
        $this->context = new LinkContext;

        $environment = new Environment([
            'html_input' => 'allow',
            'allow_unsafe_links' => false,
            'heading_permalink' => [
                'insert' => 'none',
                'apply_id_to_heading' => true,
                'id_prefix' => '',
                'fragment_prefix' => '',
                'min_heading_level' => 2,
                'max_heading_level' => 4,
            ],
            'external_link' => [
                'internal_hosts' => array_filter([$host]),
                'open_in_new_window' => true,
                'nofollow' => '',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ]);

        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addExtension(new AttributesExtension);
        $environment->addExtension(new FootnoteExtension);
        $environment->addExtension(new DescriptionListExtension);
        $environment->addExtension(new SmartPunctExtension);
        $environment->addExtension(new HeadingPermalinkExtension);
        $environment->addExtension(new ExternalLinkExtension);
        $environment->addExtension(new HighlightExtension);

        $context = $this->context;
        $environment->addEventListener(DocumentParsedEvent::class, function (DocumentParsedEvent $event) use ($context) {
            foreach ($event->getDocument()->iterator() as $node) {
                if ($node instanceof Image && $context->image) {
                    $image = ($context->image)($node->getUrl());

                    if ($image !== null) {
                        $node->setUrl($image['url']);
                        $attributes = array_filter([
                            'srcset' => $image['srcset'],
                            'sizes' => $image['srcset'] ? '(min-width: 768px) 768px, 100vw' : null,
                            'width' => $image['width'],
                            'height' => $image['height'],
                            'loading' => 'lazy',
                            'decoding' => 'async',
                        ], fn ($v) => $v !== null);
                        $attributes = array_map(fn ($v) => (string) $v, $attributes);
                        $node->data->set('attributes', array_replace($node->data->get('attributes', []), $attributes));
                    }
                } elseif ($node instanceof Link && $context->link) {
                    $url = ($context->link)($node->getUrl());

                    if ($url !== null) {
                        $node->setUrl($url);
                    }
                }
            }
        }, 100);

        $this->converter = new MarkdownConverter($environment);
    }

    /**
     * @param  Closure(string): ?string  $link
     * @param  Closure(string): ?array{url: string, srcset: ?string, width: ?int, height: ?int}  $image
     */
    public function render(string $markdown, ?Closure $link = null, ?Closure $image = null): RenderedMarkdown
    {
        [$markdown, $embeds] = Embeds::extract($markdown);

        $this->context->link = $link;
        $this->context->image = $image;

        try {
            $html = trim($this->converter->convert($markdown)->getContent());
        } finally {
            $this->context->link = $this->context->image = null;
        }

        return new RenderedMarkdown($html, self::plainText($html), self::toc($html), $embeds);
    }

    public static function plainText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b.*?</\1>#is', '', $html);
        $text = html_entity_decode(strip_tags(preg_replace('#<(/p|br|/h\d|/li|/tr|/div)>#i', "$0\n", $html)), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n{3,}/", "\n\n", $text)));
    }

    /** @return list<array{level: int, id: string, text: string}> */
    private static function toc(string $html): array
    {
        preg_match_all('#<h([2-4])\b[^>]*\bid="([^"]+)"[^>]*>(.*?)</h\1>#s', $html, $matches, PREG_SET_ORDER);

        return array_map(fn (array $m) => [
            'level' => (int) $m[1],
            'id' => $m[2],
            'text' => trim(html_entity_decode(strip_tags($m[3]), ENT_QUOTES | ENT_HTML5)),
        ], $matches);
    }
}
