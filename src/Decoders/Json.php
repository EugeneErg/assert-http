<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Decoders;

use EugeneErg\AssertHttp\Decoder;
use EugeneErg\AssertHttp\UnreadableInput;
use JsonException;
use Override;

/**
 * JSON: an object is an array with its keys.
 */
final readonly class Json implements Decoder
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
}
