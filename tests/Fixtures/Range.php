<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;

final readonly class Range
{
    public function __construct(
        #[A\GreaterThanOrEqual(0)]
        public int $min,
        public ?int $max = null,
    ) {}
}
