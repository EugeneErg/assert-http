<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Content;
use EugeneErg\AssertHttp\Decoders;
use EugeneErg\AssertHttp\Formats\Text;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Output;
use EugeneErg\AssertHttp\Psr\RequestReader;
use EugeneErg\AssertHttp\Psr\RequestWriter;
use EugeneErg\AssertHttp\Psr\ResponseReader;
use EugeneErg\AssertHttp\Psr\ResponseWriter;
use EugeneErg\AssertHttp\Tests\Fixtures\Order;
use EugeneErg\AssertHttp\UnreadableInput;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Stream;
use Nyholm\Psr7\UploadedFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Location;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Fields;
use EugeneErg\AssertHttp\Typing;
use EugeneErg\AssertHttp\Files;
use EugeneErg\AssertHttp\Formats\Form;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Parameters;
use EugeneErg\AssertHttp\Writing;

/**
 * @internal
 */
#[CoversClass(RequestReader::class)]
#[CoversClass(ResponseReader::class)]
#[CoversClass(RequestWriter::class)]
#[CoversClass(ResponseWriter::class)]
#[CoversClass(Content::class)]
#[UsesClass(Decoders::class)]
#[UsesClass(Input::class)]
#[UsesClass(Output::class)]
#[UsesClass(Json::class)]
#[UsesClass(Text::class)]
#[UsesClass(Form::class)]
#[UsesClass(Fields::class)]
#[UsesClass(Typing::class)]
#[UsesClass(Files::class)]
#[UsesClass(Parameters::class)]
#[UsesClass(Writing::class)]
#[UsesClass(Location::class)]
#[UsesClass(Path::class)]
#[UsesClass(Query::class)]
#[UsesClass(Header::class)]
#[UsesClass(Cookie::class)]
final class PsrTest extends TestCase
{
    private const string UUID = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';

    /**
     * @throws UnreadableInput
     */
    public function testAJsonRequest(): void
    {
        $request = (new ServerRequest('POST', '/orders/7?page=2&page=3', ['Content-Type' => 'application/json', 'X-Request-Id' => ['a', 'b']], '{"note": "n"}'))
            ->withCookieParams(['session' => 's', 'skip' => ['x']])
        ;
        $input = (new RequestReader())->read($request, ['id' => '7']);

        self::assertSame(['id' => '7'], $input->path);
        self::assertSame('page=2&page=3', $input->query);
        self::assertSame(['a', 'b'], $input->headers['x-request-id'] ?? null);
        self::assertSame(['session' => 's'], $input->cookies);
        self::assertSame(['note' => 'n'], $input->body);
        self::assertFalse($input->textual);
        self::assertSame([], (new RequestReader())->read(new ServerRequest('GET', '/'))->path);
    }

    /**
     * @throws UnreadableInput
     */
    public function testAFormWithFiles(): void
    {
        $file = new UploadedFile(Stream::create('x'), 1, UPLOAD_ERR_OK, 'a.txt');
        $request = (new ServerRequest('POST', '/', ['Content-Type' => 'multipart/form-data; boundary=x']))
            ->withParsedBody(['chat_id' => '5', 'nested' => ['a' => '1']])
            ->withUploadedFiles(['p1' => $file, 'nested' => ['b' => $file]])
        ;
        $input = (new RequestReader())->read($request);

        self::assertSame(['chat_id' => '5', 'nested' => ['a' => '1', 'b' => $file], 'p1' => $file], $input->body);
        self::assertTrue($input->textual);
        self::assertSame(['p1' => $file, 'nested' => ['b' => $file]], $input->files);
    }

    /**
     * @throws UnreadableInput
     */
    public function testAFormNotParsed(): void
    {
        $request = (new ServerRequest('POST', '/', ['Content-Type' => 'Application/X-WWW-Form-Urlencoded'], 'a=1'))->withParsedBody(null);

        self::assertSame([], (new RequestReader())->read($request)->body);
    }

    /**
     * @throws UnreadableInput
     */
    public function testTextAndNothing(): void
    {
        $text = (new RequestReader())->read(new ServerRequest('POST', '/', ['Content-Type' => 'text/plain'], 'hi'));
        $none = (new RequestReader())->read(new ServerRequest('GET', '/'));

        self::assertSame(['hi', true, null, false], [$text->body, $text->textual, $none->body, $none->textual]);
    }

    /**
     * @throws UnreadableInput
     */
    public function testADecoderOfYours(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/csv'], 'a;b');

        self::assertSame(['a', 'b'], (new RequestReader((new Decoders())->with('text/csv', new Fixtures\Csv())))->read($request)->body);
        self::assertSame(['a', 'b'], (new ResponseReader((new Decoders())->with('text/csv', new Fixtures\Csv())))->read(new Response(200, ['Content-Type' => 'text/csv'], 'a;b'))->body);
    }

    /**
     * @throws UnreadableInput
     */
    public function testABadBody(): void
    {
        $this->expectException(UnreadableInput::class);

        (new RequestReader())->read(new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], '{'));
    }

    /**
     * @throws UnreadableInput
     */
    public function testAResponse(): void
    {
        $input = (new ResponseReader())->read(new Response(404, ['Content-Type' => 'application/problem+json', 'X-Rate' => '5'], '{"title": "No"}'));

        self::assertSame(['content-type' => ['application/problem+json'], 'x-rate' => ['5']], $input->headers);
        self::assertSame(['title' => 'No'], $input->body);
        self::assertFalse($input->textual);
        self::assertTrue((new ResponseReader())->read(new Response(200, ['Content-Type' => 'text/plain'], 'hi'))->textual);
    }

    public function testARequest(): void
    {
        $factory = new Psr17Factory();
        $request = (new RequestWriter($factory, $factory))->write(Output::of(new Order(7, self::UUID, 'n', session: 's')), 'POST', 'https://api.test/orders/{id}');

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.test/orders/7?page=1', (string) $request->getUri());
        self::assertSame(self::UUID, $request->getHeaderLine('X-Request-Id'));
        self::assertSame('session=s', $request->getHeaderLine('Cookie'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('{"note":"n","qty":1}', (string) $request->getBody());
        self::assertSame('', (string) (new RequestWriter($factory, $factory))->write(new Output(), 'GET', '/')->getBody());
        self::assertSame('n=1', (string) (new RequestWriter($factory, $factory, new Form()))->write(new Output(body: ['n' => 1]), 'POST', '/')->getBody());
    }

    public function testAResponseWritten(): void
    {
        $factory = new Psr17Factory();
        $response = (new ResponseWriter($factory, $factory, new Text()))->write(new Output(headers: ['X-A' => ['1']], cookies: ['a' => 'x y', 'b' => '2'], body: 'hi'), 201);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame(['X-A' => ['1'], 'Content-Type' => ['text/plain; charset=utf-8'], 'Set-Cookie' => ['a=x%20y', 'b=2']], $response->getHeaders());
        self::assertSame('hi', (string) $response->getBody());

        self::assertSame(['text/plain; charset=utf-8', 'application/json'], [(new ResponseWriter($factory, $factory, new Text()))->produces(), (new ResponseWriter($factory, $factory))->produces()]);
        self::assertSame(['application/json', 'application/x-www-form-urlencoded', 'multipart/form-data'], (new RequestReader())->consumes());

        $empty = (new ResponseWriter($factory, $factory))->write(new Output());

        self::assertSame([[], 200, ''], [$empty->getHeaders(), $empty->getStatusCode(), (string) $empty->getBody()]);
        self::assertSame('{"a":1}', (string) (new ResponseWriter($factory, $factory))->write(new Output(body: ['a' => 1]))->getBody());
    }
}
