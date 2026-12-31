<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Tests\Fixtures\Batch;
use EugeneErg\AssertHttp\Tests\Fixtures\Closed;
use EugeneErg\AssertHttp\Tests\Fixtures\ClosedBatch;
use EugeneErg\AssertHttp\Tests\Fixtures\MediaGroup;
use EugeneErg\AssertHttp\Tests\Fixtures\Order;
use EugeneErg\AssertHttp\Tests\Fixtures\Photo;
use EugeneErg\AssertHttp\Tests\Fixtures\Range;
use EugeneErg\AssertHttp\Tests\Fixtures\Ranged;
use EugeneErg\AssertHttp\Tests\Fixtures\Refused;
use EugeneErg\AssertHttp\Tests\Fixtures\Search;
use EugeneErg\AssertHttp\Tests\Fixtures\Slot;
use EugeneErg\AssertHttp\Tests\Fixtures\Text;
use EugeneErg\AssertHttp\UnreadableInput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use Closure;
use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Decoded;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Location;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Resolved;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Fields;
use EugeneErg\AssertHttp\Typing;
use EugeneErg\AssertHttp\Parameters;
use EugeneErg\AssertHttp\Places;
use EugeneErg\AssertHttp\Resolvers\Attachments;
use EugeneErg\AssertHttp\Problems\Error;
use EugeneErg\AssertHttp\Problems\Problem;

/**
 * @internal
 */
#[CoversClass(Input::class)]
#[UsesClass(Problem::class)]
#[UsesClass(Error::class)]
#[CoversClass(Fields::class)]
#[CoversClass(Typing::class)]
#[CoversClass(Places::class)]
#[CoversClass(Decoded::class)]
#[CoversClass(Resolved::class)]
#[UsesClass(Parameters::class)]
#[UsesClass(Location::class)]
#[UsesClass(Path::class)]
#[UsesClass(Query::class)]
#[UsesClass(Header::class)]
#[UsesClass(Cookie::class)]
#[UsesClass(Json::class)]
#[UsesClass(Attachments::class)]
final class InputTest extends TestCase
{
    private const string UUID = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testEveryPartOfARequest(): void
    {
        $input = new Input(['id' => '7'], 'page=2&tags=a&tags=b', ['x-request-ID' => self::UUID], ['session' => 's'], ['note' => 'n', 'qty' => 3]);

        self::assertEquals(new Order(7, self::UUID, 'n', 3, 2, ['a', 'b'], 's'), $input->hydrate(Order::class));
    }

    public function testViolationsSayWhereTheValueWas(): void
    {
        $input = new Input(['id' => 'x'], 'page=0&tags=abcd', [], [], ['qty' => '3']);

        self::assertSame([
            ['path.id must be of type int, string given', ['path', 'id']],
            ['header.X-Request-Id must exist', ['header', 'X-Request-Id']],
            ['note must exist', ['note']],
            ['qty must be of type int, string given', ['qty']],
            ['query.page must be greater than 0', ['query', 'page']],
            ['length of query.tags[0] must be less than or equal to 3', ['query', 'tags', 0]],
        ], self::violations(static fn() => $input->hydrate(Order::class)));
    }

    /**
     * @throws UnreadableInput
     * @throws ValidationException
     */
    public function testAnExceptionOfYours(): void
    {
        try {
            (new Input([], '', [], [], []))->hydrate(Order::class, static fn(array $violations): Refused => new Refused($violations));
            self::fail('a request with nothing');
        } catch (Refused $refused) {
            self::assertSame(['path', 'id'], $refused->violations[0]->path);
        }
    }

    /**
     * @throws UnreadableInput
     * @throws ValidationException
     */
    public function testAMessageOfYours(): void
    {
        $this->expectExceptionObject(new ValidationException([new Violation('x', [], 'x')], 'Bad order'));

        (new Input())->hydrate(Order::class, 'Bad order');
    }

    /**
     * @throws UnreadableInput
     */
    public function testStringsAreReadAsTheTypesOfTheFields(): void
    {
        $input = new Input(
            ['parts' => '.a,b'],
            'int=5&float=1.5&bool=false&yes=1&no=0&either=5&number=1e3&kind=2&color=1&nothing=1&since=2026-01-01'
                . '&anything=5&untyped=5&ids=1,,3&plain=1&range[min]=2&range[max]=&filter[a]=1&q=find&count=3',
            ['X-Tags' => ['a', ' b']],
            ['flags' => 'x,y'],
        );

        self::assertSame([
            'int' => 5,
            'float' => 1.5,
            'bool' => false,
            'yes' => true,
            'no' => false,
            'either' => '5',
            'number' => 1000.0,
            'kind' => 2,
            'color' => '1',
            'nothing' => '1',
            'since' => '2026-01-01',
            'anything' => '5',
            'untyped' => '5',
            'ids' => [1, null, 3],
            'plain' => ['1'],
            'range' => ['min' => 2, 'max' => null],
            'q' => 'find',
            'tags' => ['a', 'b'],
            'flags' => ['x', 'y'],
            'parts' => ['a', 'b'],
            'filter' => ['a' => '1'],
        ], $input->data(Search::class));
    }

    /**
     * @param array<string, mixed> $expected
     *
     * @throws UnreadableInput
     */
    #[DataProvider('provideScalarsCases')]
    public function testScalars(string $query, array $expected): void
    {
        self::assertSame($expected, (new Input([], $query))->data(Search::class));
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function provideScalarsCases(): iterable
    {
        yield 'an int of a float' => ['float=2', ['float' => 2]];

        yield 'not an int' => ['int=1.5', ['int' => '1.5']];

        yield 'an int too big' => ['int=99999999999999999999', ['int' => '99999999999999999999']];

        yield 'an int of zeros first' => ['int=007', ['int' => '007']];

        yield 'a negative int' => ['int=-3', ['int' => -3]];

        yield 'an int with a plus' => ['int=%2B3', ['int' => '+3']];

        yield 'an int with spaces' => ['int=3%20', ['int' => '3 ']];

        yield 'a float with an exponent' => ['float=-1.5E-2', ['float' => -0.015]];

        yield 'not a float' => ['float=1.', ['float' => '1.']];

        yield 'not a float, a dot first' => ['float=.5', ['float' => '.5']];

        yield 'a float as text' => ['float=1.5x', ['float' => '1.5x']];

        yield 'a float as text, before' => ['float=x1.5', ['float' => 'x1.5']];

        yield 'true' => ['bool=true', ['bool' => true]];

        yield 'one' => ['bool=1', ['bool' => true]];

        yield 'zero' => ['bool=0', ['bool' => false]];

        yield 'not a bool' => ['bool=yes', ['bool' => 'yes']];

        yield 'true of false' => ['no=true', ['no' => true]];

        yield 'false of true' => ['yes=false', ['yes' => false]];

        yield 'empty is null' => ['int=', ['int' => null]];

        yield 'empty of a string is a string' => ['either=', ['either' => '']];

        yield 'an int of an int and a float' => ['number=4', ['number' => 4]];

        yield 'a case of a string' => ['color=blue', ['color' => 'blue']];

        yield 'a case of an int' => ['kind=x', ['kind' => 'x']];

        yield 'false of a date' => ['since=false', ['since' => 'false']];

        yield 'zero of a date' => ['since=0', ['since' => '0']];

        yield 'a list of a header with one value' => ['', []];
    }

    public function testTheTypesThenTheRules(): void
    {
        self::assertSame([
            ['query.since must be a date and time (RFC 3339) or query.since must be a date (YYYY-MM-DD)', []],
            ['query.range.min must be greater than or equal to 0', ['query', 'range', 'min']],
        ], self::violations(static fn() => (new Input([], 'range[min]=-1&since=x'))->hydrate(Search::class)));
    }

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testAnObjectOfTheDeepObjectStyle(): void
    {
        self::assertEquals(new Range(2), (new Input([], 'range[min]=2'))->hydrate(Ranged::class)->range);
    }

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testTheMediaGroupOfTelegram(): void
    {
        $photo = new SplFileInfo(__FILE__);
        $video = new SplFileInfo(__DIR__);
        $input = new Input(body: [
            'chat_id' => '42',
            'media' => '[{"type": "photo", "media": "attach://p1", "caption": "a"}, {"type": "video", "media": "attach://p2"}]',
            'disable_notification' => 'true',
            'p1' => $photo,
        ], textual: true, files: ['p2' => $video]);

        self::assertEquals(new MediaGroup(42, [new Photo('photo', $photo, 'a'), new Photo('video', $video)], true), $input->hydrate(MediaGroup::class));
    }

    public function testAnAttachmentNotThere(): void
    {
        $input = new Input(body: ['chat_id' => '42', 'media' => '[{"type": "photo", "media": "attach://p1"}, {"type": "x", "media": 5}]'], textual: true);

        self::assertSame([
            ['media[0].media must be of type SplFileInfo, string given', ['media', 0, 'media']],
            ['media[1].type must be one of ["photo", "video"]', ['media', 1, 'type']],
            ['media[1].media must be of type SplFileInfo, int given', ['media', 1, 'media']],
        ], self::violations(static fn() => $input->hydrate(MediaGroup::class)));
    }

    /**
     * @throws UnreadableInput
     */
    public function testAFieldNotInItsFormat(): void
    {
        $this->expectException(UnreadableInput::class);

        (new Input(body: ['chat_id' => '42', 'media' => '[{'], textual: true))->data(MediaGroup::class);
    }

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testTheWholeBody(): void
    {
        $input = new Input(headers: ['X-Count' => '2'], body: [['min' => '1', 'max' => ''], ['min' => '3']], textual: true);

        self::assertEquals(new Batch([new Range(1), new Range(3)], 2), $input->hydrate(Batch::class));
    }

    public function testTheWholeBodyIsNamedSo(): void
    {
        self::assertSame(
            [['body[1].min must be greater than or equal to 0', ['body', 1, 'min']]],
            self::violations(static fn() => (new Input(body: [['min' => 1], ['min' => -1]]))->hydrate(Batch::class)),
        );
        self::assertSame(
            [['length of body must be less than or equal to 5', ['body']]],
            self::violations(static fn() => (new Input(body: 'longer', textual: true))->hydrate(Text::class)),
        );
    }

    /**
     * @throws UnreadableInput
     */
    public function testAFileOfAForm(): void
    {
        $file = new SplFileInfo(__FILE__);

        self::assertSame(['type' => 'photo', 'media' => $file], (new Input(body: ['type' => 'photo', 'media' => $file], textual: true))->data(Photo::class));
        self::assertSame(['ranges' => [$file, '1']], (new Input(body: [$file, '1'], textual: true))->data(Batch::class));
    }

    /**
     * @throws UnreadableInput
     */
    public function testAParameterOfTheConstructorAndAProperty(): void
    {
        $range = new Range(1);

        self::assertSame(['size' => 5, 'range' => $range], (new Input(body: ['size' => '5', 'range' => $range], textual: true))->data(Slot::class));
    }

    /**
     * @throws UnreadableInput
     */
    public function testNoBodyAndAFieldAfter(): void
    {
        self::assertSame(['count' => 2], (new Input(headers: ['X-Count' => '2']))->data(Batch::class));
    }

    /**
     * @throws UnreadableInput
     */
    public function testHeadersAsLists(): void
    {
        $input = new Input([], 'box=min,1,max,2', ['X-Tags' => [2 => 'a'], '7' => 'seven']);

        self::assertSame(['x-tags' => ['a'], '7' => ['seven']], $input->headers);
        self::assertSame([7 => 'seven', 'box' => ['min' => 1, 'max' => 2], 'tags' => ['a']], $input->data(Search::class));
    }

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testKeysOfTheBodyNoFieldTakes(): void
    {
        self::assertSame(
            [['prioritty must not exist', ['prioritty']]],
            self::violations(static fn() => (new Input(body: ['order_id' => 'a', 'prioritty' => 'high']))->hydrate(Closed::class)),
        );
        // the query may hold more; a key of the body does not stand for a field of the query
        self::assertEquals(new Closed('a'), (new Input(query: 'utm_source=x', body: ['order_id' => 'a', 'page' => 5]))->hydrate(Closed::class));
        self::assertEquals(new Closed('a', 2), (new Input(query: 'page=2', body: ['order_id' => 'a']))->hydrate(Closed::class));
        // the whole body is the field's
        self::assertEquals(new ClosedBatch(['x' => 1]), (new Input(body: ['x' => 1]))->hydrate(ClosedBatch::class));
        // a class that takes any key is not given them
        self::assertSame(['ranges' => ['a' => 1]], (new Input(body: ['a' => 1]))->data(Batch::class));
        self::assertSame(['size' => 5], (new Input(body: ['size' => 5, 'other' => 1]))->data(Slot::class));
    }

    public function testNoBody(): void
    {
        self::assertSame([['body must exist', ['body']]], self::violations(static fn() => (new Input())->hydrate(Text::class)));
    }

    /**
     * @param Closure(): object $hydrate
     *
     * @return list<array{string, list<int|string>}>
     */
    private static function violations(Closure $hydrate): array
    {
        try {
            $hydrate();
        } catch (ValidationException $exception) {
            return array_map(static fn(Violation $violation): array => [$violation->message, $violation->path], $exception->violations);
        }

        self::fail('no violation');
    }
}
