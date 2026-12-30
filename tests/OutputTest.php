<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\Assert\ValidationException;
use EugeneErg\AssertHttp\Formats\Form;
use EugeneErg\AssertHttp\Formats\Multipart;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Output;
use EugeneErg\AssertHttp\Tests\Fixtures\Batch;
use EugeneErg\AssertHttp\Tests\Fixtures\MediaGroup;
use EugeneErg\AssertHttp\Tests\Fixtures\Both;
use EugeneErg\AssertHttp\Tests\Fixtures\Order;
use EugeneErg\AssertHttp\Tests\Fixtures\Photo;
use EugeneErg\AssertHttp\Tests\Fixtures\Range;
use EugeneErg\AssertHttp\Tests\Fixtures\Search;
use EugeneErg\AssertHttp\Tests\Fixtures\Text as TextBody;
use EugeneErg\AssertHttp\Tests\Fixtures\Unwritten;
use EugeneErg\AssertHttp\UnreadableInput;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Decoded;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Location;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Resolved;
use EugeneErg\AssertHttp\Fields;
use EugeneErg\AssertHttp\Typing;
use EugeneErg\AssertHttp\Files;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Parameters;
use EugeneErg\AssertHttp\Places;
use EugeneErg\AssertHttp\Resolvers\Attachments;
use EugeneErg\AssertHttp\Writing;

/**
 * @internal
 */
#[CoversClass(Output::class)]
#[CoversClass(Writing::class)]
#[UsesClass(Fields::class)]
#[UsesClass(Typing::class)]
#[UsesClass(Files::class)]
#[UsesClass(Input::class)]
#[UsesClass(Parameters::class)]
#[UsesClass(Places::class)]
#[UsesClass(Location::class)]
#[UsesClass(Path::class)]
#[UsesClass(Query::class)]
#[UsesClass(Header::class)]
#[UsesClass(Cookie::class)]
#[UsesClass(Decoded::class)]
#[UsesClass(Resolved::class)]
#[UsesClass(Json::class)]
#[UsesClass(Form::class)]
#[UsesClass(Multipart::class)]
#[UsesClass(Attachments::class)]
final class OutputTest extends TestCase
{
    private const string UUID = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';

    public function testEveryPartOfARequest(): void
    {
        $output = Output::of(new Order(7, self::UUID, 'n', 3, 2, ['a', 'b'], 's'));

        self::assertSame(['id' => '7'], $output->path);
        self::assertSame('page=2&tags=a&tags=b', $output->query);
        self::assertSame(['X-Request-Id' => [self::UUID]], $output->headers);
        self::assertSame(['session' => 's'], $output->cookies);
        self::assertSame(['note' => 'n', 'qty' => 3], $output->body);
        self::assertSame('/orders/7?page=2&tags=a&tags=b', $output->uri('/orders/{id}'));
        self::assertSame('/orders/7?x=1&page=2&tags=a&tags=b', $output->uri('/orders/{id}?x=1'));
    }

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testWrittenAndReadBack(): void
    {
        $order = new Order(7, self::UUID, 'n', 3, 2, ['a', 'b']);
        $output = Output::of($order);
        $input = new Input($output->path, $output->query, $output->headers, $output->cookies, $output->body);

        self::assertEquals($order, $input->hydrate(Order::class));
    }

    public function testNullsAreLeftOut(): void
    {
        $search = new Search();
        $search->range = new Range(1);
        $output = Output::of($search);

        self::assertSame('range%5Bmin%5D=1', $output->query);
        self::assertSame([], $output->headers);
        self::assertSame([], $output->cookies);
        self::assertNull($output->body);
        self::assertSame('/search?range%5Bmin%5D=1', $output->uri('/search'));
    }

    public function testParametersOfNumbers(): void
    {
        $search = new Search();
        $search->seven = 'a';
        $search->eight = 1;
        $output = Output::of($search);

        self::assertSame(['7' => ['a']], $output->headers);
        self::assertSame('8=1', $output->query);
    }

    public function testNoQuery(): void
    {
        self::assertSame('/a', (new Output())->uri('/a'));
    }

    public function testASegmentWithNoValue(): void
    {
        $this->expectExceptionObject(new LogicException('No value for {id} of "/orders/{id}".'));

        (new Output())->uri('/orders/{id}');
    }

    public function testHeadersAndContent(): void
    {
        $output = new Output(headers: ['X-A' => ['1']], cookies: ['a' => 'x y', 'b' => '2'], body: ['note' => 'n']);

        self::assertSame(['X-A' => ['1'], 'Content-Type' => ['application/json'], 'Cookie' => ['a=x%20y; b=2']], $output->requestHeaders());
        self::assertSame(['X-A' => ['1'], 'Content-Type' => ['application/x-www-form-urlencoded'], 'Set-Cookie' => ['a=x%20y', 'b=2']], $output->responseHeaders(new Form()));
        self::assertSame('{"note":"n"}', $output->content());
        self::assertSame('note=n', $output->content(new Form()));
        self::assertSame([], (new Output())->requestHeaders());
        self::assertSame([], (new Output())->responseHeaders());
        self::assertNull((new Output())->content());
    }

    /**
     * @throws ValidationException
     * @throws UnreadableInput
     */
    public function testTheMediaGroupOfTelegramBack(): void
    {
        $photo = new SplFileInfo(__FILE__);
        $video = new SplFileInfo(__DIR__ . '/Fixtures/Photo.php');
        $group = new MediaGroup(42, [new Photo('photo', $photo, 'a'), new Photo('video', $video)]);
        $output = Output::of($group);

        self::assertSame([
            'chat_id' => 42,
            'media' => '[{"type":"photo","media":"attach://media_0_media","caption":"a"},{"type":"video","media":"attach://media_1_media","caption":null}]',
            'media_0_media' => $photo,
            'media_1_media' => $video,
            'disable_notification' => false,
        ], $output->body);
        self::assertStringContainsString('name="media_0_media"; filename="OutputTest.php"', (string) $output->content(new Multipart('b')));

        $body = \is_array($output->body) ? $output->body : [];
        $input = new Input(body: $body, textual: true, files: ['media_0_media' => $photo, 'media_1_media' => $video]);

        self::assertEquals($group, $input->hydrate(MediaGroup::class));
    }

    public function testTheWholeBody(): void
    {
        self::assertSame([['min' => 1, 'max' => null]], Output::of(new Batch([new Range(1)]))->body);
        self::assertSame(['X-Count' => ['2']], Output::of(new Batch([], 2))->headers);
        self::assertSame('text', Output::of(new TextBody('text'))->body);
    }

    public function testAParameterOfTheConstructorThatIsNoProperty(): void
    {
        self::assertSame(['range' => null], Output::of(new Fixtures\Slot(5))->body);
    }

    public function testTheWholeBodyAndAKey(): void
    {
        $this->expectExceptionObject(new LogicException(Both::class . ' has a field #[Body] and keys of the body beside it: the body is one or the other.'));

        Output::of(new Both('a', 'b'));
    }

    public function testAFormatNotWritten(): void
    {
        $this->expectExceptionObject(new LogicException(Fixtures\Csv::class . ' reads values but does not write it: it is no Encoder.'));

        Output::of(new Unwritten(['a']));
    }
}
