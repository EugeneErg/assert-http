<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use SplFileInfo;

final readonly class Pair
{
    /**
     * @param list<SplFileInfo|Tree> $items
     */
    public function __construct(
        #[A\Each(Tree::class, SplFileInfo::class)]
        public array $items = [],
    ) {}
}
