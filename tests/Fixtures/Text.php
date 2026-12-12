<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\Body;

final readonly class Text
{
    public function __construct(
        #[Body]
        #[A\Length(max: 5)]
        public string $text,
    ) {}
}
