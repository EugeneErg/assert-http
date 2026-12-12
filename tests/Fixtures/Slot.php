<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

/**
 * A parameter of the constructor that is no property, and a property the constructor does not take.
 */
final class Slot
{
    public ?Range $range = null;

    private int $size;

    public function __construct(int $size)
    {
        $this->size = $size;
    }

    public function size(): int
    {
        return $this->size;
    }
}
