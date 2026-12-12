<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Formats;

use EugeneErg\AssertHttp\Decoder;
use EugeneErg\AssertHttp\Encoder;
use EugeneErg\AssertHttp\Files;
use EugeneErg\AssertHttp\UnreadableInput;
use JsonException;
use LogicException;
use Override;

/**
 * JSON: an object is an array with its keys; a float keeps its fraction (1.0).
 */
final readonly class Json implements Decoder, Encoder
{
    #[Override]
    public function decode(string $text): mixed
    {
        try {
            return json_decode($text, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnreadableInput('Not JSON: ' . $exception->getMessage(), 0, $exception);
        }
    }

    #[Override]
    public function textual(): bool
    {
        return false;
    }

    #[Override]
    public function encode(mixed $data): string
    {
        if (Files::within($data)) {
            throw new LogicException('A file cannot be written in JSON: send it as multipart/form-data.');
        }

        try {
            return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        } catch (JsonException $exception) {
            throw new LogicException('Not to be written in JSON: ' . $exception->getMessage(), 0, $exception);
        }
    }

    #[Override]
    public function type(): string
    {
        return 'application/json';
    }
}
