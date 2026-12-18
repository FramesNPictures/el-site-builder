<?php

namespace Fnp\ElSiteBuilder\View;

use Fnp\ElSiteBuilder\Markdown\Embeds;
use Livewire\Livewire;
use ReflectionClass;

/**
 * Puts the embedded components back into compiled HTML: each placeholder is replaced by the mounted
 * Livewire component. Components that declare a `currentPath` property get the page's path.
 */
final class EmbedRenderer
{
    /**
     * @param  list<array{name: string, params: array<string, mixed>}>  $embeds
     */
    public static function render(string $html, array $embeds, ?string $currentPath, string $key = 'body'): string
    {
        if ($embeds === []) {
            return $html;
        }

        return preg_replace_callback(Embeds::PLACEHOLDER_PATTERN, function (array $m) use ($embeds, $currentPath, $key) {
            $embed = $embeds[(int) $m[1]] ?? null;
            $class = $embed === null ? null : Embeds::resolve($embed['name']);

            if ($class === null) {
                return '';
            }

            $params = $embed['params'];

            if ($currentPath !== null && self::accepts($class, 'currentPath')) {
                $params['currentPath'] = $currentPath;
            }

            return Livewire::mount($class, $params, "embed-{$key}-{$m[1]}");
        }, $html);
    }

    private static function accepts(string $class, string $name): bool
    {
        $reflection = new ReflectionClass($class);

        if ($reflection->hasProperty($name) && $reflection->getProperty($name)->isPublic()) {
            return true;
        }

        if ($reflection->hasMethod('mount')) {
            foreach ($reflection->getMethod('mount')->getParameters() as $parameter) {
                if ($parameter->getName() === $name) {
                    return true;
                }
            }
        }

        return false;
    }
}
