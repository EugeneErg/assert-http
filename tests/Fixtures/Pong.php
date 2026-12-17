<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

final readonly class Pong
{
    public function __construct(
        public ?Pang $other = null,
    ) {}
}
