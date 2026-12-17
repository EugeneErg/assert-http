<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use ArrayObject;
use EugeneErg\AssertHttp\Attributes\Responds;
use EugeneErg\AssertHttp\Attributes\Status;
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\{Gone as Away, Locked};
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\OrderNotFound;
use RuntimeException;
use Stringable;
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\Nameless;

/**
 * Actions of the answers and failures of the tests.
 */
abstract class Shop
{
    use ShopTrait;

    final public function helper(): int
    {
        $eol = PHP_EOL;
        $length = static fn(): int => \strlen($eol);

        return $length();
    }

    /**
     * Shows an order.
     *
     * @throws Away|OrderNotFound when it is not, or no more
     * @throws Locked
     * @throws Failures\Moved
     * @throws Nameless
     * @throws RuntimeException   not a failure
     * @throws OrderNotFound      again
     */
    abstract public function show(): Order;

    #[Status(201)]
    abstract public function store(): Order;

    abstract public function queue(): Queued;

    #[Status(201)]
    abstract public function either(): Order|Queued;

    abstract public function none(): void;

    #[Status(205)]
    abstract public function reset(): void;

    abstract public function maybe(): ?Order;

    /**
     * @return null|ArrayObject<int, string>
     */
    abstract public function maybeFramework(): ?ArrayObject;

    abstract public function anything(): mixed;

    abstract public function text(): string;

    abstract public function stringable(): Stringable;

    #[Responds(Order::class, 203)]
    #[Responds(status: 404)]
    abstract public function declared(): Order;

    /**
     * @return ArrayObject<int, string>
     */
    abstract public function framework(): ArrayObject;

    abstract public function nowhere(): Nowhere; // @phpstan-ignore class.notFound (a class there is not)

    /**
     * @throws Unknown not a class @phpstan-ignore throws.notThrowable
     */
    abstract public function quiet(): void;

    abstract public function nothing(): void;
}
