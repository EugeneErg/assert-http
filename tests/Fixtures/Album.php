<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use Psr\Http\Message\UploadedFileInterface;

final readonly class Album
{
    /**
     * @param list<UploadedFileInterface> $files
     */
    public function __construct(
        public string $title,
        #[A\Each(UploadedFileInterface::class)]
        public array $files = [],
    ) {}
}
