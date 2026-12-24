<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\ToData;

/**
 * One value in the data: "5 EUR".
 */
final readonly class Price
{
    private function __construct(public int $amount) {}

    #[FromData]
    public static function parse(string $text): self
    {
        return new self((int) $text);
    }

    public static function of(int $amount): self
    {
        return new self($amount);
    }

    #[ToData]
    public function text(): string
    {
        return $this->amount . ' EUR';
    }
}
