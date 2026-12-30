<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use EugeneErg\AssertHttp\Fields;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Output;
use EugeneErg\AssertHttp\Tests\Fixtures\Courier;
use EugeneErg\AssertHttp\Tests\Fixtures\Delivery;
use EugeneErg\AssertHttp\Tests\Fixtures\Filter;
use EugeneErg\AssertHttp\Tests\Fixtures\Paged;
use EugeneErg\AssertHttp\Tests\Fixtures\Pickup;
use EugeneErg\AssertHttp\Typing;
use EugeneErg\AssertHttp\UnreadableInput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * The strings of a form in the types of the class they are for, when it may be one of several.
 *
 * @internal
 */
#[CoversClass(Typing::class)]
#[CoversClass(Fields::class)]
#[UsesNamespace('EugeneErg\AssertHttp')]
final class TypingTest extends TestCase
{
    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testEitherClassOfAUnion(): void
    {
        $pickup = ['type' => 'pickup', 'shop' => '5', 'paid' => 'true'];
        $courier = ['type' => 'courier', 'address' => '7'];

        self::assertEquals(new Delivery(new Pickup('pickup', 5, true)), self::made(['by' => $pickup]));
        self::assertEquals(new Delivery(new Courier('courier', '7')), self::made(['by' => $courier]));
        self::assertEquals(
            new Delivery(routes: [[], [new Pickup('pickup', 5, true)]]),
            self::made(['routes' => [[], [$pickup]]]),
        );
    }

    /**
     * What is made of one place is not taken for another.
     *
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testEachPlaceIsItsOwn(): void
    {
        $data = static fn(string $shop): array => ['type' => 'pickup', 'shop' => $shop, 'then' => ['type' => 'pickup', 'shop' => $shop . '0']];
        $made = static fn(int $shop): Pickup => new Pickup('pickup', $shop, then: new Pickup('pickup', 10 * $shop));

        self::assertEquals(
            new Delivery($made(1), [[$made(3), $made(4)], [$made(5), $made(6)]], $made(2), next: new Delivery($made(7), back: $made(8))),
            self::made(['by' => $data('1'), 'back' => $data('2'), 'routes' => [[$data('3'), $data('4')], [$data('5'), $data('6')]], 'next' => ['by' => $data('7'), 'back' => $data('8')]]),
        );
    }

    /**
     * @throws UnreadableInput
     */
    public function testAnArrayWhereAStringIsMeant(): void
    {
        $data = ['routes' => ['c'], 'notes' => ['a', ['b' => '1']]];

        self::assertSame($data, (new Input(body: $data, textual: true))->data(Delivery::class));
    }

    /**
     * A shop with a mistake is a shop still: its number is no string.
     *
     * @throws UnreadableInput
     */
    public function testTheClassWithTheLeastWrong(): void
    {
        $data = (new Input(body: ['by' => ['type' => 'pickup', 'shop' => '-5', 'paid' => 'false']], textual: true))->data(Delivery::class);

        self::assertSame(['by' => ['type' => 'pickup', 'shop' => -5, 'paid' => false]], $data);
    }

    /**
     * The first, when nothing tells them apart.
     *
     * @throws UnreadableInput
     */
    public function testAsMuchWrongForBoth(): void
    {
        $data = (new Input(body: ['by' => ['type' => 'none', 'address' => 'a', 'shop' => '5']], textual: true))->data(Delivery::class);

        self::assertSame(['by' => ['type' => 'none', 'address' => 'a', 'shop' => '5']], $data);

        // which is the first depends on who asks: a pickup names itself first
        $data = (new Input(body: ['by' => ['type' => 'pickup', 'shop' => '1', 'then' => ['type' => 'none', 'address' => 'a', 'shop' => '5']]], textual: true))->data(Delivery::class);

        self::assertSame(['by' => ['type' => 'pickup', 'shop' => 1, 'then' => ['type' => 'none', 'address' => 'a', 'shop' => 5]]], $data);
    }

    /**
     * Two classes at each of 60 levels would be 2^60 values.
     *
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testAUnionInsideAUnion(): void
    {
        $data = ['type' => 'pickup', 'shop' => '60'];
        $expected = new Pickup('pickup', 60);

        for ($level = 59; $level > 0; --$level) {
            $data = ['type' => 'pickup', 'shop' => (string) $level, 'then' => $data];
            $expected = new Pickup('pickup', $level, then: $expected);
        }

        self::assertEquals(new Delivery($expected), self::made(['by' => $data]));
    }

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testAClassInsideItself(): void
    {
        $input = new Input(query: 'not[id]=5', body: ['id' => '7'], textual: true);

        self::assertEquals(new Filter(7, new Filter(5)), $input->hydrate(Filter::class));
    }

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testAParameterOfTheNameOfAProperty(): void
    {
        $paged = (new Input(query: 'p=2&size=20'))->hydrate(Paged::class);

        self::assertSame([2, 20], [$paged->page, $paged->size]);
        self::assertSame('p=2&size=20', Output::of($paged)->query);

        try {
            (new Input(query: 'p=-2'))->hydrate(Paged::class);
            self::fail('there is no page -2');
        } catch (ValidationException $exception) {
            self::assertSame(['query.p must be greater than 0'], array_map(static fn(Violation $violation): string => $violation->message, $exception->violations));
        }
    }

    /**
     * @param array<string, mixed> $body
     *
     * @throws ValidationException
     * @throws UnreadableInput
     */
    private static function made(array $body): Delivery
    {
        return (new Input(body: $body, textual: true))->hydrate(Delivery::class);
    }
}
