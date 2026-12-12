<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\AssertHttp\Attributes\Style;
use LogicException;
use Closure;

/**
 * Parameters written in the styles of OpenAPI, as Parameters reads them: a value, a list, or an object of names
 * to values, by what the value is.
 *
 * @internal
 */
final class Writing
{
    /**
     * The parts of a query string for one parameter, encoded: ["id=3", "id=4"].
     *
     * @return list<string>
     */
    public static function query(string $name, Style $style, bool $explode, mixed $value): array
    {
        $key = rawurlencode($name);

        if (!\is_array($value)) {
            return [$key . '=' . rawurlencode(self::text($value))];
        }

        $items = self::items($value, rawurlencode(...));

        if (!array_is_list($value)) {
            return match (true) {
                $style === Style::DeepObject => array_map(static fn(string $item, int|string $at): string => "{$key}%5B" . rawurlencode((string) $at) . "%5D={$item}", $items, array_keys($items)),
                $explode => array_map(static fn(string $item, int|string $at): string => rawurlencode((string) $at) . "={$item}", $items, array_keys($items)),
                default => [$key . '=' . self::pairs($items, rawurlencode(...))],
            };
        }

        if ($explode && $style === Style::Form) {
            // the nulls left out leave no gaps
            return array_map(static fn(string $item): string => "{$key}={$item}", array_values($items));
        }

        $delimiter = match ($style) {
            Style::SpaceDelimited => '%20',
            Style::PipeDelimited => '|',
            default => ',',
        };

        return [$key . '=' . implode($delimiter, $items)];
    }

    /**
     * A segment of the path, encoded.
     */
    public static function segment(string $name, Style $style, bool $explode, mixed $value): string
    {
        return self::simple($name, $style, $explode, $value, rawurlencode(...));
    }

    /**
     * A header (the simple style), as it is.
     */
    public static function header(mixed $value, bool $explode): string
    {
        return self::simple('', Style::Simple, $explode, $value, static fn(string $text): string => $text);
    }

    /**
     * A cookie: a list or an object in one value.
     */
    public static function cookie(mixed $value): string
    {
        if (!\is_array($value)) {
            return self::text($value);
        }

        $items = self::items($value, static fn(string $text): string => $text);

        return array_is_list($value) ? implode(',', $items) : self::pairs($items, static fn(string $text): string => $text);
    }

    /**
     * A value as a parameter writes it: true is "true", a number its digits.
     */
    public static function text(mixed $value): string
    {
        return match (true) {
            $value === true => 'true',
            $value === false => 'false',
            \is_string($value), \is_int($value), \is_float($value) => (string) $value,
            default => throw new LogicException(\sprintf('A parameter is a string, a number or a bool, not %s.', get_debug_type($value))),
        };
    }

    /**
     * @param Closure(string): string $encode
     */
    private static function simple(string $name, Style $style, bool $explode, mixed $value, Closure $encode): string
    {
        [$prefix, $delimiter] = match ($style) {
            Style::Label => ['.', $explode ? '.' : ','],
            Style::Matrix => [';', $explode ? ';' : ','],
            default => ['', ','],
        };
        $named = $style === Style::Matrix ? $encode($name) . '=' : '';

        if (!\is_array($value)) {
            return $prefix . $named . $encode(self::text($value));
        }

        $items = self::items($value, $encode);

        if (array_is_list($value)) {
            // a matrix exploded names each item: ";id=3;id=4"
            return $prefix . ($style === Style::Matrix && $explode ? implode($delimiter, array_map(static fn(string $item): string => $named . $item, $items)) : $named . implode($delimiter, $items));
        }

        if ($explode) {
            return $prefix . implode($delimiter, array_map(static fn(string $item, int|string $at): string => $encode((string) $at) . "={$item}", $items, array_keys($items)));
        }

        return $prefix . $named . self::pairs($items, $encode);
    }

    /**
     * @param array<array-key, mixed> $value
     * @param Closure(string): string $encode
     *
     * @return array<array-key, string>
     */
    private static function items(array $value, Closure $encode): array
    {
        return array_map(static fn(mixed $item): string => $encode(self::text($item)), array_filter($value, static fn(mixed $item): bool => $item !== null));
    }

    /**
     * "role,admin,firstName,Alex": names and values one after another.
     *
     * @param array<array-key, string> $items
     * @param Closure(string): string  $encode
     */
    private static function pairs(array $items, Closure $encode): string
    {
        $parts = [];

        foreach ($items as $at => $item) {
            $parts[] = $encode((string) $at);
            $parts[] = $item;
        }

        return implode(',', $parts);
    }
}
