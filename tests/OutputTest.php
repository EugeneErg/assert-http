<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\Assert\ValidationException;
use EugeneErg\AssertHttp\Formats\Form;
use EugeneErg\AssertHttp\Formats\Multipart;
use EugeneErg\AssertHttp\Formats\Text;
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
use Nyholm\Psr7\Factory\Psr17Factory;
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
#[UsesClass(Text::class)]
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

    public function testHeadersContentAndOptions(): void
    {
        $output = new Output(headers: ['X-A' => ['1']], cookies: ['a' => 'x y', 'b' => '2'], body: ['note' => 'n']);

        self::assertSame(['X-A' => ['1'], 'Content-Type' => ['application/json'], 'Cookie' => ['a=x%20y; b=2']], $output->headers());
        self::assertSame('{"note":"n"}', $output->content());
        self::assertSame('note=n', $output->content(new Form()));
        self::assertSame(['headers' => $output->headers(new Form()), 'body' => 'note=n'], $output->options(new Form()));
        self::assertSame(['headers' => []], (new Output())->options());
        self::assertNull((new Output())->content());
    }

    public function testARequestOfPsr(): void
    {
        $factory = new Psr17Factory();
        $request = Output::of(new Order(7, self::UUID, 'n', session: 's'))->request($factory, $factory, 'POST', 'https://api.test/orders/{id}');

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.test/orders/7?page=1', (string) $request->getUri());
        self::assertSame(self::UUID, $request->getHeaderLine('X-Request-Id'));
        self::assertSame('session=s', $request->getHeaderLine('Cookie'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('{"note":"n","qty":1}', (string) $request->getBody());
        self::assertSame('', (string) (new Output())->request($factory, $factory, 'GET', '/')->getBody());
    }

    public function testAResponseOfPsr(): void
    {
        $factory = new Psr17Factory();
        $response = (new Output(headers: ['X-A' => ['1']], cookies: ['a' => 'x y', 'b' => '2'], body: 'hi'))->response($factory, $factory, 201, new Text());

        self::assertSame(201, $response->getStatusCode());
        self::assertSame(['X-A' => ['1'], 'Content-Type' => ['text/plain; charset=utf-8'], 'Set-Cookie' => ['a=x%20y', 'b=2']], $response->getHeaders());
        self::assertSame('hi', (string) $response->getBody());
        self::assertSame([], (new Output())->response($factory, $factory)->getHeaders());
        self::assertSame(200, (new Output())->response($factory, $factory)->getStatusCode());
        self::assertSame('', (string) (new Output())->response($factory, $factory)->getBody());
    }

    public function testAResponseOfSymfony(): void
    {
        $response = (new Output(headers: ['X-A' => ['1']], cookies: ['a' => 'x y'], body: ['note' => 'n']))->toSymfony(201);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('1', $response->headers->get('X-A'));
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertSame('{"note":"n"}', $response->getContent());
        self::assertSame(['a' => 'x y'], array_map(static fn($cookie): ?string => $cookie->getValue(), array_column(array_map(static fn($cookie): array => ['name' => $cookie->getName(), 'cookie' => $cookie], $response->headers->getCookies()), 'cookie', 'name')));

        $empty = (new Output())->toSymfony();

        self::assertSame(200, $empty->getStatusCode());
        self::assertSame('', $empty->getContent());
        self::assertFalse($empty->headers->has('Content-Type'));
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
