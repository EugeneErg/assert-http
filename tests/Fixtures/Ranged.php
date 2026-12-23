<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Style;

/**
 * Takes an object from the query.
 */
final readonly class Ranged
{
    public function __construct(
        #[Query(style: Style::DeepObject)]
        public Range $range,
    ) {}
}
