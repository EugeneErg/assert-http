<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use Closure;
use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Responds;
use EugeneErg\AssertHttp\Attributes\Style;
use EugeneErg\AssertHttp\Decoders;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Output;
use EugeneErg\AssertHttp\Problems\Error;
use EugeneErg\AssertHttp\Problems\Problem;
use EugeneErg\AssertHttp\Tests\Fixtures\Batch;
use EugeneErg\AssertHttp\Tests\Fixtures\Odd;
use EugeneErg\AssertHttp\Tests\Fixtures\Order;
use EugeneErg\AssertHttp\Tests\Fixtures\Search;
use LogicException;
use ReflectionException;
use ReflectionFunction;
use stdClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use EugeneErg\AssertHttp\Attributes\Location;
use EugeneErg\AssertHttp\Fields;
use EugeneErg\AssertHttp\Files;
use EugeneErg\AssertHttp\Formats\Form;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Parameters;
use EugeneErg\AssertHttp\Places;
use EugeneErg\AssertHttp\Writing;
use EugeneErg\AssertHttp\UnreadableInput;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Assert;
use EugeneErg\AssertHttp\Attributes\OmitNulls;

/**
 * What the document of OpenAPI needs to be true: the styles it allows, the body of a problem, the responses.
 *
 * @internal
 */
#[CoversClass(Problem::class)]
#[CoversClass(Error::class)]
#[CoversClass(Responds::class)]
#[CoversClass(OmitNulls::class)]
#[CoversClass(Places::class)]
#[CoversClass(Parameters::class)]
#[CoversClass(Location::class)]
#[CoversClass(Path::class)]
#[CoversClass(Query::class)]
#[CoversClass(Header::class)]
#[CoversClass(Cookie::class)]
#[CoversClass(Decoders::class)]
#[CoversClass(Fields::class)]
#[CoversClass(Files::class)]
#[CoversClass(Output::class)]
#[UsesClass(Input::class)]
#[UsesClass(Writing::class)]
#[UsesClass(Json::class)]
#[UsesClass(Form::class)]
final class OpenApiReadyTest extends TestCase
{
    /**
     * @param Closure(): object $make
     */
    #[DataProvider('provideStylesOfAPartCases')]
    public function testStylesOfAPart(Closure $make, ?string $refused): void
    {
        if ($refused !== null) {
            $this->expectExceptionObject(new LogicException($refused));
        }

        self::assertIsObject($make());
    }

    /**
     * @return iterable<string, array{Closure(): object, ?string}>
     */
    public static function provideStylesOfAPartCases(): iterable
    {
        yield 'a path, label' => [static fn(): Path => new Path(style: Style::Label), null];

        yield 'a path, matrix' => [static fn(): Path => new Path(style: Style::Matrix), null];

        yield 'a path, form' => [static fn(): Path => new Path(style: Style::Form), 'The style form is not one of path: simple, label, matrix.'];

        yield 'a query, deep' => [static fn(): Query => new Query(style: Style::DeepObject), null];

        yield 'a query, pipes' => [static fn(): Query => new Query(style: Style::PipeDelimited), null];

        yield 'a query, spaces' => [static fn(): Query => new Query(style: Style::SpaceDelimited), null];

        yield 'a query, simple' => [static fn(): Query => new Query(style: Style::Simple), 'The style simple is not one of query: form, spaceDelimited, pipeDelimited, deepObject.'];

        yield 'a header, label' => [static fn(): Header => new Header(style: Style::Label), 'The style label is not one of header: simple.'];

        yield 'a cookie, cookie' => [static fn(): Cookie => new Cookie(style: Style::Cookie), null];

        yield 'a cookie, deep' => [static fn(): Cookie => new Cookie(style: Style::DeepObject), 'The style deepObject is not one of cookie: form, cookie.'];
    }

    /**
     * @throws UnreadableInput
     */
    public function testACookieOfTheStyleOfCookies(): void
    {
        self::assertSame(['flags' => ['x', 'y'], 'flag' => 'z'], (new Input(cookies: ['flags' => 'x,y', 'flag' => 'z']))->data(Fixtures\CookieList::class));
        self::assertFalse((new Cookie(style: Style::Cookie))->explode);
    }

    /**
     * @param class-string<Fixtures\DeepScalar|Fixtures\PipeExploded|Fixtures\QueryObjects|Fixtures\SpaceScalar> $class
     *
     * @throws UnreadableInput
     */
    #[DataProvider('provideStylesOfAFieldCases')]
    public function testStylesOfAField(string $class, string $refused): void
    {
        try {
            (new Input())->data($class);
            self::fail('read');
        } catch (LogicException $exception) {
            self::assertSame($class . $refused, $exception->getMessage());
        }

        $object = new $class();
        $object->id = $class === Fixtures\DeepScalar::class || $class === Fixtures\SpaceScalar::class ? 1 : [];

        $this->expectExceptionObject(new LogicException($class . $refused));

        Output::of($object);
    }

    /**
     * @return iterable<string, array{class-string<Fixtures\DeepScalar|Fixtures\PipeExploded|Fixtures\QueryObjects|Fixtures\SpaceScalar>, string}>
     */
    public static function provideStylesOfAFieldCases(): iterable
    {
        yield 'deep, one value' => [Fixtures\DeepScalar::class, '::$id is no object: the style deepObject writes an object.'];

        yield 'spaces, one value' => [Fixtures\SpaceScalar::class, '::$id: the style spaceDelimited writes a list or an object in one value, not exploded.'];

        yield 'pipes, exploded' => [Fixtures\PipeExploded::class, '::$id: the style pipeDelimited writes a list or an object in one value, not exploded.'];

        yield 'a list of objects' => [Fixtures\QueryObjects::class, '::$id is a list of objects: a parameter cannot write one; send it in the body.'];
    }

    /**
     * @throws UnreadableInput
     */
    public function testAListInOneValue(): void
    {
        self::assertSame(['id' => ['a', 'b']], (new Input([], 'id=a%20b'))->data(Fixtures\SpaceList::class));
    }

    public function testTheStatusOfAProblem(): void
    {
        $rule = Assert::attributes(Problem::class);
        $problem = static fn(int $status): array => ['title' => 't', 'status' => $status];

        self::assertSame([true, true, false, false], [$rule->validate($problem(100)), $rule->validate($problem(599)), $rule->validate($problem(99)), $rule->validate($problem(600))]);
    }

    public function testTheProblemOfViolations(): void
    {
        $input = new Input(['id' => 'x'], 'page=0&tags=abcd', [], [], ['qty' => '3']);

        self::assertEquals(Problem::invalid([
            new Error('path', '/id', 'type', 'path.id must be of type int, string given'),
            new Error('header', '/X-Request-Id', 'exists', 'header.X-Request-Id must exist'),
            new Error('body', '/note', 'exists', 'note must exist'),
            new Error('body', '/qty', 'type', 'qty must be of type int, string given'),
            new Error('query', '/page', 'greaterThan', 'query.page must be greater than 0'),
            new Error('query', '/tags/0', 'lessThanOrEqual', 'length of query.tags[0] must be less than or equal to 3'),
        ]), self::problem($input, Order::class));
    }

    public function testTheProblemOfAWholeBodyAnAlternativeAndAnEscape(): void
    {
        self::assertEquals(
            [new Error('body', '/1/min', 'greaterThanOrEqual', 'body[1].min must be greater than or equal to 0')],
            self::problem(new Input(body: [['min' => 1], ['min' => -1]]), Batch::class)->errors,
        );
        self::assertEquals(
            [new Error('query', '/since', 'any', 'query.since must be a date and time (RFC 3339) or query.since must be a date (YYYY-MM-DD)')],
            self::problem(new Input([], 'since=x'), Search::class)->errors,
        );
        self::assertEquals(
            [new Error('body', '/a~1b~0c', 'greaterThan', 'a/b~c must be greater than 0')],
            self::problem(new Input(body: ['a/b~c' => -1]), Odd::class)->errors,
        );
    }

    public function testAProblemWritten(): void
    {
        self::assertSame(
            ['title' => 'Bad Request', 'status' => 400, 'type' => 'about:blank', 'detail' => 'Not JSON'],
            Output::of(Problem::unreadable('Not JSON'))->body,
        );
        self::assertSame(
            ['title' => 'Unprocessable Content', 'status' => 422, 'type' => 'about:blank', 'detail' => 'The request breaks the rules of its fields.', 'errors' => [['in' => 'query', 'pointer' => '/page', 'code' => 'positive', 'detail' => 'd']]],
            Output::of(Problem::invalid([new Error('query', '/page', 'positive', 'd')]))->body,
        );
    }

    #[DataProvider('provideRespondsCases')]
    public function testResponds(?string $class, int $status, ?string $refused): void
    {
        if ($refused !== null) {
            $this->expectExceptionObject(new LogicException($refused));
        }

        $responds = new Responds($class, $status); // @phpstan-ignore argument.type (a class there is not, refused)

        self::assertSame([$class, $status], [$responds->class, $responds->status]);
    }

    /**
     * @return iterable<string, array{?string, int, ?string}>
     */
    public static function provideRespondsCases(): iterable
    {
        yield 'a body' => [Order::class, 201, null];

        yield 'no body' => [null, 204, null];

        yield 'the lowest' => [null, 100, null];

        yield 'the highest' => [null, 599, null];

        yield 'too low' => [null, 99, '99 is not a status of a response.'];

        yield 'too high' => [null, 600, '600 is not a status of a response.'];

        yield 'no such class' => ['Nowhere\Thing', 200, 'There is no class Nowhere\Thing to respond with.'];
    }

    /**
     * @throws ReflectionException
     */
    public function testRespondsOnAClosure(): void
    {
        $closure = #[Responds(Order::class, 201)] #[Responds(status: 404)] static fn(): null => null;

        self::assertEquals([new Responds(Order::class, 201), new Responds(status: 404)], Responds::of(new ReflectionFunction($closure)));
        self::assertSame([], Responds::of(new ReflectionFunction(static fn(): null => null)));
    }

    #[DataProvider('provideTheCheckOfRespondsCases')]
    public function testTheCheckOfResponds(object $data, int $status, ?string $refused): void
    {
        $declared = [new Responds(status: 404), new Responds(Order::class, 201)];

        if ($refused !== null) {
            $this->expectExceptionObject(new LogicException($refused));
        }

        Responds::check($declared, $data, $status, 'App\OrderController::show');

        self::assertSame([false, true], [$declared[0]->accepts($data, $status), $declared[1]->accepts($data, $status)]);
    }

    /**
     * @return iterable<string, array{object, int, ?string}>
     */
    public static function provideTheCheckOfRespondsCases(): iterable
    {
        $refused = static fn(string $class, int $status): string => 'App\OrderController::show answered ' . $class . ' with ' . $status . ', which no #[Responds] of it declares: add #[Responds(' . $class . '::class, ' . $status . ')].';
        $order = new Order(1, 'r', 'n');

        yield 'declared' => [$order, 201, null];

        yield 'another status' => [$order, 200, $refused(Order::class, 200)];

        yield 'another class' => [new stdClass(), 201, $refused(stdClass::class, 201)];

        yield 'a status without a body' => [$order, 404, $refused(Order::class, 404)];
    }

    public function testNothingDeclared(): void
    {
        $this->expectExceptionObject(new LogicException('The controller answered stdClass with 200, which no #[Responds] of it declares: add #[Responds(stdClass::class, 200)].'));

        Responds::check([], new stdClass(), 200, 'The controller');
    }

    public function testRespondsNamesSomething(): void
    {
        self::assertSame([Order::class, 200], [(new Responds(Order::class))->class, (new Responds(Order::class))->status]);

        $this->expectExceptionObject(new LogicException('A response names the class of its body, or its status: #[Responds(status: 204)].'));

        new Responds();
    }

    /**
     * @throws UnreadableInput
     */
    public function testACookieListExploded(): void
    {
        $this->expectExceptionObject(new LogicException(Fixtures\CookieExploded::class . '::$flags: a cookie holds a list or an object in one value, not exploded.'));

        (new Input())->data(Fixtures\CookieExploded::class);
    }

    public function testTheTypesOfDecoders(): void
    {
        $decoders = (new Decoders())->with('text/csv', new Fixtures\Csv());

        self::assertSame(['text/csv', 'application/json', 'application/x-www-form-urlencoded'], $decoders->types());
        self::assertSame(['text/csv', 'application/json', 'application/x-www-form-urlencoded', 'multipart/form-data'], $decoders->consumed());
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('provideFilesTakenCases')]
    public function testFilesTaken(string $class, bool $taken): void
    {
        self::assertSame($taken, Files::taken($class));
    }

    /**
     * @return iterable<string, array{class-string, bool}>
     */
    public static function provideFilesTakenCases(): iterable
    {
        yield 'none' => [Order::class, false];

        yield 'a file' => [Fixtures\Photo::class, true];

        yield 'a list of files' => [Fixtures\Album::class, true];

        yield 'in a list of classes' => [Fixtures\MediaGroup::class, true];

        yield 'in a class held' => [Fixtures\Post::class, true];

        yield 'a class that holds itself' => [Fixtures\Tree::class, false];

        yield 'classes that hold each other' => [Fixtures\Ping::class, false];

        yield 'a file among the rules of each' => [Fixtures\Pair::class, true];

        yield 'a file among types' => [Fixtures\Note::class, true];
    }

    /**
     * @param class-string $class
     */
    private static function problem(Input $input, string $class): Problem
    {
        try {
            $input->hydrate($class, static fn(array $violations, Problem $problem): RuntimeException => new Fixtures\Answered($problem));
        } catch (Fixtures\Answered $answered) {
            return $answered->problem;
        } catch (ValidationException|UnreadableInput $exception) {
            self::fail('not answered: ' . $exception->getMessage());
        }

        self::fail('no violation');
    }
}
