<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Problems;

use EugeneErg\Assert\Attributes as A;

/**
 * A violation in a Problem: where the value was — the part of the request, as `in` of a parameter of OpenAPI, and
 * a JSON Pointer (RFC 6901) within it — the code of the rule of Assert, and its message for a person.
 */
final readonly class Error
{
    public function __construct(
        #[A\In(['body', 'query', 'path', 'header', 'cookie'])]
        public string $in,
        public string $pointer,
        public string $code,
        public string $detail,
    ) {}
}
