<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes\Equal;

final readonly class Courier
{
    public function __construct(
        #[Equal('courier')]
        public string $type,
        public string $address,
        public self|Pickup|null $then = null,
    ) {}
}
