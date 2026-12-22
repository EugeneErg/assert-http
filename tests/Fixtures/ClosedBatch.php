<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\Body;

#[A\Keys(extra: false)]
final readonly class ClosedBatch
{
    /**
     * @param array<string, int> $sizes
     */
    public function __construct(#[Body] public array $sizes) {}
}
