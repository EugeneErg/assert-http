<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

final readonly class Post
{
    public function __construct(
        public Tree $tree,
        public ?Album $album = null,
    ) {}
}
