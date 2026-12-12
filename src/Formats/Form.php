<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Formats;

use EugeneErg\AssertHttp\Decoder;
use EugeneErg\AssertHttp\Encoder;
use EugeneErg\AssertHttp\Files;
use LogicException;
use Override;

/**
 * A form, application/x-www-form-urlencoded, as PHP reads it: "a[]=1&a[]=2" is a list.
 * A value true is "1", false "0", null is left out.
 */
final readonly class Form implements Decoder, Encoder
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

    #[Override]
    public function encode(mixed $data): string
    {
        if (Files::within($data)) {
            throw new LogicException('A file cannot be written in a form: send it as multipart/form-data.');
        }

        return http_build_query(\is_array($data) ? $data : [], '', '&', PHP_QUERY_RFC3986);
    }

    #[Override]
    public function type(): string
    {
        return 'application/x-www-form-urlencoded';
    }
}
