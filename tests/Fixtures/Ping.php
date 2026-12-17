<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

final readonly class Ping
{
    public function __construct(
        public ?Pong $other = null,
    ) {}
}
