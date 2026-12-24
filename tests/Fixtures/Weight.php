<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes\FromData;

/**
 * Of a number, or of its grams and kilograms.
 */
final readonly class Weight
{
    public function __construct(public int $kilograms, public int $grams = 0) {}

    #[FromData]
    public static function ofGrams(int $grams): self
    {
        return new self(intdiv($grams, 1000), $grams % 1000);
    }
}
