<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\Query;

/**
 * A list of objects in a query, which no style writes.
 */
final class QueryObjects
{
    /** @var null|list<Range> */
    #[Query]
    #[A\Each(Range::class)]
    public ?array $id = null;
}
