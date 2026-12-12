<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\Body;
use EugeneErg\AssertHttp\Attributes\Header;

final readonly class Batch
{
    /**
     * @param list<Range> $ranges
     */
    public function __construct(
        #[Body]
        #[A\Each(Range::class)]
        public array $ranges,
        #[Header('X-Count')]
        public ?int $count = null,
    ) {}
}
