<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use ArrayIterator;
use ArrayObject;
use EugeneErg\AssertHttp\Answers;
use EugeneErg\AssertHttp\Attributes\Responds;
use EugeneErg\AssertHttp\Attributes\Status;
use EugeneErg\AssertHttp\Failures;
use EugeneErg\AssertHttp\Problems\FailureException;
use EugeneErg\AssertHttp\Problems\Problem;
use EugeneErg\AssertHttp\Tests\Fixtures\Bracketed;
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\BadInput;
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\Gone;
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\Locked;
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\Moved;
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\Nameless;
use EugeneErg\AssertHttp\Tests\Fixtures\Failures\OrderNotFound;
use EugeneErg\AssertHttp\Tests\Fixtures\Order;
use EugeneErg\AssertHttp\Tests\Fixtures\Queued;
use EugeneErg\AssertHttp\Tests\Fixtures\Shop;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use ReflectionFunction;
use ReflectionMethod;
use RuntimeException;
use Stringable;
use EugeneErg\AssertHttp\Fields;
use EugeneErg\AssertHttp\Typing;
use EugeneErg\AssertHttp\Imports;

/**
 * @internal
 */
#[CoversClass(Answers::class)]
#[CoversClass(Failures::class)]
#[UsesClass(Imports::class)]
#[CoversClass(Status::class)]
#[CoversClass(FailureException::class)]
#[UsesClass(Responds::class)]
#[UsesClass(Problem::class)]
#[UsesClass(Fields::class)]
#[UsesClass(Typing::class)]
final class AnswersTest extends TestCase
{
    /**
     * @param list<Responds> $answers
     *
     * @throws ReflectionException
     */
    #[DataProvider('provideAnswersCases')]
    public function testAnswers(string $method, array $answers): void
    {
        self::assertEquals($answers, Answers::of(new ReflectionMethod(Shop::class, $method), [Stringable::class, ArrayObject::class]));
    }

    /**
     * @return iterable<string, array{string, list<Responds>}>
     */
    public static function provideAnswersCases(): iterable
    {
        yield 'a class of data' => ['show', [new Responds(Order::class)]];

        yield 'a status of the action' => ['store', [new Responds(Order::class, 201)]];

        yield 'a status of the class' => ['queue', [new Responds(Queued::class, 202)]];

        yield 'a union, the class over the action' => ['either', [new Responds(Order::class, 201), new Responds(Queued::class, 202)]];

        yield 'void' => ['none', [new Responds(status: 204)]];

        yield 'void of a status' => ['reset', [new Responds(status: 205)]];

        yield 'a scalar' => ['text', []];

        yield 'a reply of the framework' => ['stringable', []];


        yield 'declared' => ['declared', [new Responds(Order::class, 203), new Responds(status: 404)]];

        yield 'a reply of a class of the framework' => ['framework', []];

        yield 'a reply of the framework that may be null' => ['maybeFramework', []];

        yield 'mixed' => ['anything', []];

        yield 'a class there is not' => ['nowhere', []];
    }

    public function testAClassOfTheFrameworkUntold(): void
    {
        self::assertEquals([new Responds(ArrayObject::class)], Answers::of(new ReflectionMethod(Shop::class, 'framework')));
    }

    public function testNoType(): void
    {
        self::assertSame([], Answers::of(new ReflectionMethod(ArrayIterator::class, 'current')));
    }

    /**
     * @throws ReflectionException
     */
    public function testNullAnswersNothing(): void
    {
        $this->expectExceptionObject(new LogicException(Shop::class . '::maybe may return null, which answers nothing: return a class, or void, or declare #[Responds].'));

        Answers::of(new ReflectionMethod(Shop::class, 'maybe'));
    }

    /**
     * @throws ReflectionException
     */
    public function testAClosureMayNotReturnNull(): void
    {
        $this->expectExceptionObject(new LogicException('A closure may return null, which answers nothing: return a class, or void, or declare #[Responds].'));

        Answers::of(new ReflectionFunction(static fn(): ?Order => null));
    }

    /**
     * @throws ReflectionException
     */
    public function testFailures(): void
    {
        self::assertSame(
            [Gone::class, OrderNotFound::class, Locked::class, Moved::class, Nameless::class],
            Failures::of(new ReflectionMethod(Shop::class, 'show')),
        );
        self::assertSame([], Failures::of(new ReflectionMethod(Shop::class, 'quiet')));
        self::assertSame([], Failures::of(new ReflectionMethod(Shop::class, 'nothing')));
        self::assertSame([Gone::class, OrderNotFound::class, Locked::class], Failures::of(new ReflectionMethod(Bracketed::class, 'show')));
    }

    /**
     * @throws ReflectionException
     */
    public function testTheFailuresOfAClosure(): void
    {
        self::assertSame([Gone::class, OrderNotFound::class], Failures::of(new ReflectionFunction(
            /**
             * @throws Gone
             * @throws OrderNotFound
             */
            static fn(): null => null,
        )));
    }

    public function testStatuses(): void
    {
        self::assertSame([404, 423, 400], [Failures::status(OrderNotFound::class), Failures::status(Locked::class), Failures::status(BadInput::class)]);
        self::assertSame(['Not Found', 'Unprocessable Content', 'Error'], [Failures::title(404), Failures::title(422), Failures::title(499)]);
    }

    /**
     * @param class-string<FailureException> $class
     */
    #[DataProvider('provideAStatusRefusedCases')]
    public function testAStatusRefused(string $class): void
    {
        $this->expectExceptionObject(new LogicException(\sprintf('The failure %s has the status it is answered with: #[Status(404)] on its class, from 400.', $class)));

        Failures::status($class);
    }

    /**
     * @return iterable<string, array{class-string<FailureException>}>
     */
    public static function provideAStatusRefusedCases(): iterable
    {
        yield 'none' => [Nameless::class];

        yield 'below 400' => [Moved::class];
    }

    public function testTheProblemOfAFailure(): void
    {
        $previous = new RuntimeException('cause');
        $failure = new OrderNotFound('Order 7 is not found.', $previous);

        self::assertEquals(new Problem('Not Found', 404, detail: 'Order 7 is not found.'), $failure->problem());
        self::assertSame([$previous, 0], [$failure->getPrevious(), $failure->getCode()]);
        self::assertEquals(new Problem('Gone', 410), (new Gone())->problem());
    }

    #[DataProvider('provideAStatusOfNoResponseCases')]
    public function testAStatusOfNoResponse(int $code): void
    {
        $this->expectExceptionObject(new LogicException($code . ' is not a status of a response.'));

        new Status($code);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function provideAStatusOfNoResponseCases(): iterable
    {
        yield 'below' => [99];

        yield 'above' => [600];
    }

    public function testStatusesAtTheEdges(): void
    {
        self::assertSame([100, 599], [(new Status(100))->code, (new Status(599))->code]);
    }
}
