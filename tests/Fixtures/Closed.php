<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\Query;

#[A\Keys(A\KeyCase::Snake, extra: false)]
final readonly class Closed
{
    public function __construct(
        public string $orderId,
        #[Query]
        public int $page = 1,
        public ?string $priority = null,
    ) {}
}
