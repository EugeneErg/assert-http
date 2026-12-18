<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\Assert\Message;
use EugeneErg\Assert\Violation;
use EugeneErg\AssertHttp\Problems\Error;

/**
 * Violations about a field of the path, the query, the headers or the cookies, said where the value was:
 * "page must ..." of #[Query('page')] is "query.page must ...".
 *
 * @internal
 */
final class Places
{
    /**
     * @param non-empty-list<Violation>                $violations
     * @param array<array-key, non-empty-list<string>> $places     the start of the path of each key of the data
     *
     * @return non-empty-list<Violation>
     */
    public static function locate(array $violations, array $places): array
    {
        return array_map(static fn(Violation $violation): Violation => self::violation($violation, $places), $violations);
    }

    /**
     * The errors of a Problem: each violation where its value was, in the part of the request and a JSON Pointer
     * within it, with its message as it is said there.
     *
     * @param non-empty-list<Violation>                $violations as Assert found them, at the keys of the data
     * @param non-empty-list<Violation>                $located    the same, said where they were
     * @param array<array-key, non-empty-list<string>> $places
     *
     * @return non-empty-list<Error>
     */
    public static function errors(array $violations, array $located, array $places): array
    {
        return array_map(static function (Violation $violation, Violation $said) use ($places): Error {
            $path = $violation->code === Violation::ANY ? ($violation->alternatives[0][0] ?? $violation)->path : $violation->path;
            $place = $path === [] ? null : $places[$path[0]] ?? null;
            [$in, $parts] = $place === null ? ['body', $path] : [$place[0], [...\array_slice($place, 1), ...\array_slice($path, 1)]];

            return new Error($in, self::pointer($parts), $violation->code, $said->message);
        }, $violations, $located);
    }

    /**
     * A JSON Pointer (RFC 6901): "/lines/0/qty", "~" and "/" escaped; "" for the whole.
     *
     * @param list<int|string> $parts
     */
    private static function pointer(array $parts): string
    {
        return implode('', array_map(static fn(int|string $part): string => '/' . str_replace(['~', '/'], ['~0', '~1'], (string) $part), $parts));
    }

    /**
     * @param array<array-key, non-empty-list<string>> $places
     */
    private static function violation(Violation $violation, array $places): Violation
    {
        /** @var list<non-empty-list<Violation>> $alternatives as many as there were */
        $alternatives = array_map(
            static fn(array $violations): array => array_map(static fn(Violation $item): Violation => self::violation($item, $places), $violations),
            $violation->alternatives,
        );

        if ($violation->code === Violation::ANY) {
            return Violation::anyOf($alternatives);
        }

        $arguments = $violation->arguments;
        $paths = array_map(static fn(array $path): array => self::path($path, $places), $violation->paths);

        // the subject lies at the path of the violation, the other arguments that name a value at theirs
        foreach (($violation->path === [] ? [] : ['subject' => $violation->path]) + $violation->paths as $argument => $path) {
            $text = $arguments[$argument] ?? '';
            $label = self::label($path);

            // the name the path made, after "length of" or alone; a name of a translation stays as it is
            if ($text === $label || str_ends_with($text, ' of ' . $label)) {
                $arguments[$argument] = substr($text, 0, -\strlen($label)) . self::label(self::path($path, $places));
            }
        }

        return new Violation(
            $violation->code,
            self::path($violation->path, $places),
            $arguments === $violation->arguments ? $violation->message : Message::render($violation->template, $arguments),
            $violation->parameters,
            $violation->negated,
            $alternatives,
            $violation->template,
            $arguments,
            $paths,
        );
    }

    /**
     * @param list<int|string>                         $path
     * @param array<array-key, non-empty-list<string>> $places
     *
     * @return list<int|string>
     */
    private static function path(array $path, array $places): array
    {
        if ($path === [] || !isset($places[$path[0]])) {
            return $path;
        }

        return [...$places[$path[0]], ...\array_slice($path, 1)];
    }

    /**
     * The name of a path in a message, as Assert writes it: "lines[0].qty".
     *
     * @param list<int|string> $path
     */
    private static function label(array $path): string
    {
        $label = '';

        foreach ($path as $key) {
            $label .= \is_int($key) ? '[' . $key . ']' : ($label === '' ? '' : '.') . $key;
        }

        return $label === '' ? 'value' : $label;
    }
}
