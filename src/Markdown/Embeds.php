<?php

namespace Fnp\ElSiteBuilder\Markdown;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Component;

/**
 * Livewire components embedded in markdown, on a line of their own:
 *
 *     <livewire:collection path="news" sort="-date" :limit="6" template="card" />
 *
 * At build time the tag becomes a placeholder, and the component is mounted when the page is rendered
 * (<x-site.body>). Only allow-listed components can be embedded: config site.embeds, and the project's
 * classes in Site\Livewire\Embeds (sites/app/Livewire/Embeds).
 *
 * Attributes: name="text" → string, :name="json" → decoded JSON, bare name → true; kebab-case → camelCase.
 */
final class Embeds
{
    public const PROJECT_NAMESPACE = 'Site\\Livewire\\Embeds\\';

    public const PLACEHOLDER_PATTERN = '#<div data-embed="(\d+)"[^>]*></div>#';

    private const TAG_PATTERN = '#^ {0,3}<livewire:([a-z0-9][a-z0-9.-]*)((?:\s+:?[a-zA-Z_][\w-]*(?:="[^"]*"|=\'[^\']*\')?)*)\s*/?>\s*$#';

    private const ATTRIBUTE_PATTERN = '#(:?)([a-zA-Z_][\w-]*)(?:="([^"]*)"|=\'([^\']*)\')?#';

    /**
     * @return array{0: string, 1: list<array{name: string, params: array<string, mixed>}>}
     *
     * @throws InvalidArgumentException
     */
    public static function extract(string $markdown): array
    {
        $embeds = [];
        $fence = null;
        $lines = preg_split('/\R/', $markdown);

        foreach ($lines as $i => $line) {
            if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $m)) {
                $marker = $m[1][0];
                $fence = $fence === null ? $marker : ($fence === $marker ? null : $fence);

                continue;
            }

            if ($fence !== null || ! preg_match('/^ {0,3}<livewire:/', $line)) {
                continue;
            }

            if (! preg_match(self::TAG_PATTERN, $line, $m)) {
                throw new InvalidArgumentException('malformed embed ['.trim($line).']: write <livewire:name attribute="value" :json=\'{"a": 1}\' /> on a line of its own');
            }

            if (self::resolve($m[1]) === null) {
                throw new InvalidArgumentException("unknown embed <livewire:{$m[1]}>: use one of ".implode(', ', self::names()));
            }

            $index = count($embeds);
            $embeds[] = ['name' => $m[1], 'params' => self::attributes($m[1], $m[2])];
            $lines[$i] = "\n<div data-embed=\"{$index}\" data-component=\"".e($m[1])."\"></div>\n";
        }

        return [implode("\n", $lines), $embeds];
    }

    /** @return class-string<Component>|null */
    public static function resolve(string $name): ?string
    {
        if (! preg_match('/^[a-z0-9][a-z0-9.-]*$/', $name)) {
            return null;
        }

        $project = self::PROJECT_NAMESPACE.implode('\\', array_map(Str::studly(...), explode('.', $name)));

        if (class_exists($project) && is_subclass_of($project, Component::class)) {
            return $project;
        }

        $class = config('site.embeds.'.$name);

        return is_string($class) && class_exists($class) ? $class : null;
    }

    /** @return list<string> */
    public static function names(): array
    {
        $names = array_keys((array) config('site.embeds', []));
        $directory = app_path('Livewire/Embeds');

        if (is_dir($directory)) {
            foreach (glob($directory.'/*.php') as $file) {
                $names[] = Str::kebab(basename($file, '.php'));
            }
        }

        return array_values(array_unique($names));
    }

    /** @return array<string, mixed> */
    private static function attributes(string $name, string $source): array
    {
        $params = [];
        preg_match_all(self::ATTRIBUTE_PATTERN, $source, $matches, PREG_SET_ORDER);

        foreach ($matches as $m) {
            $key = Str::camel($m[2]);
            $raw = isset($m[4]) ? $m[4] : (($m[3] ?? '') !== '' || str_contains($m[0], '=') ? ($m[3] ?? '') : null);

            if ($raw === null) {
                $params[$key] = true;
            } elseif ($m[1] === ':') {
                try {
                    $params[$key] = json_decode(html_entity_decode($raw), true, flags: JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    throw new InvalidArgumentException("<livewire:{$name}>: :{$m[2]} must be JSON, got [{$raw}]");
                }
            } else {
                $params[$key] = html_entity_decode($raw);
            }
        }

        return $params;
    }
}
