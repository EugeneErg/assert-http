<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use SplFileInfo;

final readonly class Note
{
    public function __construct(
        public Tree|SplFileInfo|null $attachment = null,
    ) {}
}
