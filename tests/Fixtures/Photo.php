<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use SplFileInfo;

final readonly class Photo
{
    public function __construct(
        #[A\In(['photo', 'video'])]
        public string $type,
        public SplFileInfo $media,
        public ?string $caption = null,
    ) {}
}
