<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;

/**
 * A key of the body a JSON Pointer escapes.
 */
final readonly class Odd
{
    public function __construct(
        #[A\From('a/b~c')]
        #[A\Positive]
        public int $value,
    ) {}
}
