<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Formats;

use EugeneErg\AssertHttp\Encoder;
use EugeneErg\AssertHttp\Files;
use Closure;
use Override;
use LogicException;
use Psr\Http\Message\UploadedFileInterface;
use SplFileInfo;
use Stringable;

/**
 * multipart/form-data: the fields as a form names them ("a[0][b]"), the files as parts of their own with their
 * names and types; an adapter of a framework tells the name its uploaded files were sent with. A value true is "1",
 * false "0", null is left out.
 */
final readonly class Multipart implements Encoder
{
    public string $boundary;

    /**
     * @param null|Closure(SplFileInfo|UploadedFileInterface): ?string $name the name a file was sent with, where it
     *                                                                       keeps one apart from its path (an uploaded
     *                                                                       file of a framework); null for its own
     */
    public function __construct(?string $boundary = null, private ?Closure $name = null)
    {
        // a boundary is not a secret: it only must not be in the content
        $this->boundary = $boundary ?? hash('xxh128', uniqid('', true));
    }

    #[Override]
    public function encode(mixed $data): string
    {
        $parts = '';

        foreach ($this->fields(\is_array($data) ? $data : [], null) as [$name, $value]) {
            $parts .= "--{$this->boundary}\r\nContent-Disposition: form-data; name=\"" . self::quoted($name) . '"';

            if (!\is_string($value)) {
                [$file, $type, $content] = Files::part($value);
                $file = ($this->name === null ? null : ($this->name)($value)) ?? $file;
                $parts .= '; filename="' . self::quoted($file) . "\"\r\nContent-Type: {$type}\r\n\r\n{$content}\r\n";
            } else {
                $parts .= "\r\n\r\n{$value}\r\n";
            }
        }

        return $parts . "--{$this->boundary}--\r\n";
    }

    #[Override]
    public function type(): string
    {
        return 'multipart/form-data; boundary=' . $this->boundary;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return list<array{string, SplFileInfo|string|UploadedFileInterface}> the name of each field, and its string or its file
     */
    private function fields(array $data, ?string $prefix): array
    {
        $fields = [];

        foreach ($data as $key => $value) {
            $name = $prefix === null ? (string) $key : "{$prefix}[{$key}]";

            if (\is_array($value)) {
                array_push($fields, ...$this->fields($value, $name));
            } elseif ($value !== null) {
                $fields[] = [$name, $value instanceof SplFileInfo || $value instanceof UploadedFileInterface ? $value : self::text($value)];
            }
        }

        return $fields;
    }

    private static function text(mixed $value): string
    {
        return match (true) {
            // true is "1" as PHP writes it
            $value === false => '0',
            \is_scalar($value) || $value instanceof Stringable => (string) $value,
            default => throw new LogicException(\sprintf('A field of a form is a string, not %s.', get_debug_type($value))),
        };
    }

    /**
     * A name in quotes, as browsers write it: a quote and a line break escaped.
     */
    private static function quoted(string $name): string
    {
        return str_replace(['"', "\r", "\n"], ['%22', '%0D', '%0A'], $name);
    }
}
