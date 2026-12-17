<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Status;

#[Status(202)]
final readonly class Queued
{
    public function __construct(
        public string $job,
    ) {}
}
