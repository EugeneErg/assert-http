<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\AssertHttp\Attributes\Style;

/**
 * Parameters read in the styles of OpenAPI: a scalar, a list or an object (a map of names to values) from the
 * text of the request. Every value is a string; the types of the fields make the rest of them.
 *
 * @internal
 */
final class Parameters
{
    public const int SCALAR = 0;

    public const int LIST = 1;

    public const int MAP = 2;

    /**
     * A parameter of a query string; null when it is not there.
     *
     * @param list<array{string, string}> $pairs the names and values of the query, decoded, in order
     * @param self::*                     $shape
     *
     * @return null|array<array-key, string>|string
     */
    public static function query(array $pairs, string $name, Style $style, bool $explode, int $shape): array|string|null
    {
        if ($style === Style::DeepObject) {
            $map = [];

            foreach ($pairs as [$key, $value]) {
                if (str_starts_with($key, $name . '[') && str_ends_with($key, ']')) {
                    $map[substr($key, \strlen($name) + 1, -1)] = $value;
                }
            }

            return $map === [] ? null : $map;
        }

        if ($explode && $shape === self::MAP) {
            $map = [];

            foreach ($pairs as [$key, $value]) {
                $map[$key] = $value;
            }

            return $map === [] ? null : $map;
        }

        // a list of PHP's own way, "ids[]=1&ids[]=2", is read too
        $values = array_column(array_filter(
            $pairs,
            static fn(array $pair): bool => $pair[0] === $name || ($shape === self::LIST && $pair[0] === $name . '[]'),
        ), 1);

        if ($values === []) {
            return null;
        }

        if ($explode && $shape === self::LIST) {
            return $values;
        }

        $delimiter = match ($style) {
            Style::SpaceDelimited => ' ',
            Style::PipeDelimited => '|',
            default => ',',
        };

        return self::shaped($values[0], $delimiter, $shape);
    }

    /**
     * The pairs of a query string, decoded as a form is: "+" is a space.
     *
     * @return list<array{string, string}>
     */
    public static function pairs(string $query): array
    {
        $pairs = [];

        foreach (explode('&', $query) as $part) {
            if ($part === '') {
                continue;
            }

            [$key, $value] = self::split($part);
            $pairs[] = [urldecode($key), urldecode($value)];
        }

        return $pairs;
    }

    /**
     * A segment of the path (simple, label, matrix) or a header (simple).
     *
     * @param self::* $shape
     *
     * @return array<array-key, string>|string
     */
    public static function segment(string $text, string $name, Style $style, bool $explode, int $shape): array|string
    {
        if ($style === Style::Label) {
            $text = str_starts_with($text, '.') ? substr($text, 1) : $text;

            return $explode ? self::exploded($text, '.', $shape) : self::shaped($text, ',', $shape);
        }

        if ($style === Style::Matrix) {
            $text = str_starts_with($text, ';') ? substr($text, 1) : $text;

            if ($explode && $shape !== self::SCALAR) {
                $parts = explode(';', $text);

                return $shape === self::MAP
                    ? self::exploded(implode(',', $parts), ',', $shape)
                    : array_map(static fn(string $part): string => self::valueOf($part, $name), $parts);
            }

            return self::shaped(self::valueOf($text, $name), ',', $shape);
        }

        return $explode ? self::exploded($text, ',', $shape) : self::shaped($text, ',', $shape);
    }

    /**
     * One value as a scalar, a list of the delimiter, or an object of names and values one after another.
     *
     * @param non-empty-string $delimiter
     * @param self::*          $shape
     *
     * @return array<array-key, string>|string
     */
    public static function shaped(string $text, string $delimiter, int $shape): array|string
    {
        if ($shape === self::SCALAR) {
            return $text;
        }

        $items = $text === '' ? [] : explode($delimiter, $text);

        if ($shape === self::LIST) {
            return $items;
        }

        $map = [];

        foreach (array_chunk($items, 2) as $pair) {
            $map[$pair[0]] = $pair[1] ?? '';
        }

        return $map;
    }

    /**
     * Items one per name: a list of values, or an object of "name=value".
     *
     * @param non-empty-string $delimiter
     * @param self::*          $shape
     *
     * @return array<array-key, string>|string
     */
    private static function exploded(string $text, string $delimiter, int $shape): array|string
    {
        if ($shape !== self::MAP) {
            return self::shaped($text, $delimiter, $shape);
        }

        $map = [];

        foreach ($text === '' ? [] : explode($delimiter, $text) as $item) {
            [$key, $value] = self::split($item);
            $map[$key] = $value;
        }

        return $map;
    }

    /**
     * "name=value" as the name and the value; the value is empty with no "=".
     *
     * @return array{string, string}
     */
    private static function split(string $item): array
    {
        $at = strpos($item, '=');

        return $at === false ? [$item, ''] : [substr($item, 0, $at), substr($item, $at + 1)];
    }

    /**
     * "id=5" of a matrix as "5"; the text as it is when it names another.
     */
    private static function valueOf(string $text, string $name): string
    {
        return str_starts_with($text, $name . '=') ? substr($text, \strlen($name) + 1) : $text;
    }
}
