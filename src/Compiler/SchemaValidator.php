<?php

namespace Fnp\ElSiteBuilder\Compiler;

use Carbon\CarbonImmutable;
use Fnp\ElSiteBuilder\Content\ContentFile;
use Throwable;

/**
 * Checks entries against the `_schema.yaml` of their folder (and the folders above it):
 *
 *     fields:
 *       role: { type: string, required: true }
 *       joined: { type: date }
 *       level: { enum: [junior, senior] }
 *
 * Types: string, number, integer, bool, date, list, map, url. A folder's own index page is not checked.
 */
final class SchemaValidator
{
    private const TYPES = ['string', 'number', 'integer', 'bool', 'date', 'list', 'map', 'url'];

    /** @param  array<string, array<string, mixed>>  $fields */
    public static function validate(ContentFile $file, array $fields): void
    {
        foreach ($fields as $name => $rule) {
            $rule = is_array($rule) ? $rule : ['type' => $rule];
            $present = $file->has($name) && $file->get($name) !== null;

            if (! $present) {
                if (($rule['required'] ?? false) === true && ! ($name === 'date' && $file->date() !== null)) {
                    throw new InvalidContentException($file->source, "[{$name}] is required here (_schema.yaml)");
                }

                continue;
            }

            $value = $file->get($name);

            if (isset($rule['type']) && ! self::matches($rule['type'], $value)) {
                throw new InvalidContentException($file->source, "[{$name}] must be a {$rule['type']}");
            }

            if (isset($rule['enum']) && ! in_array($value, (array) $rule['enum'], true)) {
                throw new InvalidContentException($file->source, "[{$name}] must be one of: ".implode(', ', (array) $rule['enum']));
            }
        }
    }

    /** @return array<string, array<string, mixed>> */
    public static function fieldsOf(ContentFile $schema): array
    {
        $fields = $schema->get('fields', []);

        if (! is_array($fields)) {
            throw new InvalidContentException($schema->source, '[fields] must be a map of field → rules');
        }

        foreach ($fields as $name => $rule) {
            $type = is_array($rule) ? ($rule['type'] ?? null) : $rule;

            if ($type !== null && ! in_array($type, self::TYPES, true)) {
                throw new InvalidContentException($schema->source, "[{$name}] has an unknown type [{$type}], use one of: ".implode(', ', self::TYPES));
            }
        }

        return $fields;
    }

    private static function matches(string $type, mixed $value): bool
    {
        return match ($type) {
            'string' => is_string($value),
            'number' => is_int($value) || is_float($value),
            'integer' => is_int($value),
            'bool' => is_bool($value),
            'list' => is_array($value) && array_is_list($value),
            'map' => is_array($value) && ! array_is_list($value),
            'url' => is_string($value) && (filter_var($value, FILTER_VALIDATE_URL) !== false || str_starts_with($value, '/')),
            'date' => self::isDate($value),
            default => true,
        };
    }

    private static function isDate(mixed $value): bool
    {
        if (! is_string($value) && ! is_int($value)) {
            return false;
        }

        try {
            CarbonImmutable::parse((string) $value);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
