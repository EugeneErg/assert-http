<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;

final readonly class Tree
{
    /**
     * @param list<Tree> $children
     */
    public function __construct(
        public string $name,
        #[A\Each(self::class)]
        public array $children = [],
        public ?self $parent = null,
    ) {}
}
