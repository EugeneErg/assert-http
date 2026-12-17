<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

final readonly class Pang
{
    public function __construct(
        public ?Ping $other = null,
    ) {}
}
