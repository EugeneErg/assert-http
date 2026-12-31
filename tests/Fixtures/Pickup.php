<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes\Equal;
use EugeneErg\Assert\Attributes\Positive;

final readonly class Pickup
{
    public function __construct(
        #[Equal('pickup')]
        public string $type,
        #[Positive]
        public int $shop,
        public bool $paid = false,
        public self|Courier|null $then = null,
    ) {}
}
