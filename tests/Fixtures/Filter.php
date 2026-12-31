<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Style;

final readonly class Filter
{
    public function __construct(
        public ?int $id = null,
        #[Query(style: Style::DeepObject)]
        public ?self $not = null,
    ) {}
}
