<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\Assert\Attributes\Positive;

/**
 * Its parameters tell where they are, and the property of the name of one only keeps the value.
 */
final class Paged
{
    public int $page;

    #[Query]
    public int $size;

    public function __construct(
        #[Query('p')]
        #[Positive]
        int $page,
        int $size = 10,
    ) {
        $this->page = $page;
        $this->size = $size;
    }
}
