<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Formats;

use EugeneErg\AssertHttp\Decoder;
use EugeneErg\AssertHttp\Encoder;
use LogicException;
use Override;
use Stringable;

/**
 * Plain text: the body is the string.
 */
final readonly class Text implements Decoder, Encoder
{
    #[Override]
    public function decode(string $text): string
    {
        return $text;
    }

    #[Override]
    public function textual(): bool
    {
        return true;
    }

    #[Override]
    public function encode(mixed $data): string
    {
        return match (true) {
            \is_string($data), \is_int($data), \is_float($data), $data instanceof Stringable => (string) $data,
            default => throw new LogicException(\sprintf('Text is a string, not %s.', get_debug_type($data))),
        };
    }

    #[Override]
    public function type(): string
    {
        return 'text/plain; charset=utf-8';
    }
}
