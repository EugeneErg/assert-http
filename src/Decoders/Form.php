<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Decoders;

use EugeneErg\AssertHttp\Decoder;
use Override;

/**
 * A form, application/x-www-form-urlencoded, as PHP reads it: "a[]=1&a[]=2" is a list.
 */
final readonly class Form implements Decoder
{
    /**
     * @return array<array-key, mixed>
     */
    #[Override]
    public function decode(string $text): array
    {
        parse_str($text, $data);

        return $data;
    }

    #[Override]
    public function textual(): bool
    {
        return true;
    }
}
