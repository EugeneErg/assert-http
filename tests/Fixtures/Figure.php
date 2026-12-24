<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes\FromData;

/**
 * Of the lengths of its sides, or of its own fields.
 */
final readonly class Figure
{
    public function __construct(public int $sides) {}

    /**
     * @param array<array-key, mixed>|string $sides
     */
    #[FromData]
    public static function of(array|string $sides): self
    {
        return new self(\is_array($sides) ? \count($sides) : (int) $sides);
    }
}
