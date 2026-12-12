<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Decoded;

/**
 * A field in a format that is read but not written.
 */
final readonly class Unwritten
{
    /**
     * @param list<string> $values
     */
    public function __construct(
        #[Decoded(Csv::class)]
        public array $values,
    ) {}
}
