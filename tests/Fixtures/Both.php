<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Body;

/**
 * The whole body and a key of it: one or the other.
 */
final readonly class Both
{
    public function __construct(
        #[Body]
        public string $text,
        public string $note,
    ) {}
}
