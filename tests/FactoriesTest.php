<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Decoders;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\UnreadableInput;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Stream;
use Nyholm\Psr7\UploadedFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile as SymfonyFile;
use Symfony\Component\HttpFoundation\Request;
use stdClass;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Parameters;
use Nyholm\Psr7\Response;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

/**
 * @internal
 */
#[CoversClass(Input::class)]
#[UsesClass(Decoders::class)]
#[UsesClass(Json::class)]
#[UsesClass(Parameters::class)]
final class FactoriesTest extends TestCase
{
    /**
     * @throws UnreadableInput
     */
    public function testAJsonRequestOfSymfony(): void
    {
        $request = Request::create('/orders/7?page=2&tags=a&tags=b', 'POST', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_REQUEST_ID' => 'r'], cookies: ['session' => 's', 'skip' => ['x']], content: '{"note": "n", "qty": 3}');
        $request->attributes->set('_route_params', ['id' => '7', 'object' => new stdClass()]);
        $request->headers->set('X-None', [null, 'a']); // @phpstan-ignore argument.type (a null the bag holds, as all() says it may)
        $input = Input::of($request);

        self::assertSame(['id' => '7'], $input->path);
        self::assertSame('page=2&tags=a&tags=b', $input->query);
        self::assertSame(['r'], $input->headers['x-request-id'] ?? null);
        self::assertSame(['a'], $input->headers['x-none'] ?? null);
        self::assertSame(['session' => 's'], $input->cookies);
        self::assertSame(['note' => 'n', 'qty' => 3], $input->body);
        self::assertFalse($input->textual);
        self::assertSame([], $input->files);
    }

    /**
     * @throws UnreadableInput
     * @throws FileException
     */
    public function testAFormOfSymfonyWithFiles(): void
    {
        $file = new SymfonyFile(__FILE__, 'photo.jpg', test: true);
        $request = Request::create('/', 'POST', ['chat_id' => '5', 'nested' => ['a' => '1']], files: ['p1' => $file, 'nested' => ['b' => $file]], server: ['CONTENT_TYPE' => 'multipart/form-data; boundary=x']);
        $input = Input::of($request, ['id' => '1']);

        self::assertSame(['id' => '1'], $input->path);
        self::assertSame(['chat_id' => '5', 'nested' => ['a' => '1', 'b' => $file], 'p1' => $file], $input->body);
        self::assertTrue($input->textual);
        self::assertSame(['p1' => $file, 'nested' => ['b' => $file]], $input->files);
    }

    /**
     * @throws UnreadableInput
     */
    public function testAnUrlencodedFormOfSymfony(): void
    {
        $request = Request::create('/', 'POST', ['a' => '1'], server: ['CONTENT_TYPE' => 'Application/X-WWW-Form-Urlencoded']);

        self::assertSame(['a' => '1'], Input::of($request)->body);
    }

    /**
     * @throws UnreadableInput
     */
    public function testTextOfSymfony(): void
    {
        $input = Input::of(Request::create('/', 'POST', server: ['CONTENT_TYPE' => 'text/plain'], content: 'hello'));

        self::assertSame('hello', $input->body);
        self::assertTrue($input->textual);
    }

    /**
     * @throws UnreadableInput
     */
    public function testNoBodyOfSymfony(): void
    {
        $request = Request::create('/');
        $request->headers->remove('Content-Type');
        $input = Input::of($request);

        self::assertNull($input->body);
        self::assertFalse($input->textual);
        self::assertSame([], $input->path);
    }

    /**
     * @throws UnreadableInput
     */
    public function testAFormIsWhatSymfonyParsed(): void
    {
        $request = Request::create('/', 'POST', server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], content: 'a=1');
        $input = Input::of($request, decoders: new Decoders());

        self::assertSame([], $input->body);
    }

    /**
     * @throws UnreadableInput
     */
    public function testABadBodyOfSymfony(): void
    {
        $this->expectException(UnreadableInput::class);

        Input::of(Request::create('/', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: '{'));
    }

    /**
     * @throws UnreadableInput
     */
    public function testAJsonRequestOfPsr(): void
    {
        $request = (new ServerRequest('POST', '/orders/7?page=2&page=3', ['Content-Type' => 'application/json', 'X-Request-Id' => ['a', 'b']], '{"note": "n"}'))
            ->withCookieParams(['session' => 's', 'skip' => ['x']])
        ;
        $input = Input::ofPsr($request, ['id' => '7']);

        self::assertSame(['id' => '7'], $input->path);
        self::assertSame('page=2&page=3', $input->query);
        self::assertSame(['a', 'b'], $input->headers['x-request-id'] ?? null);
        self::assertSame(['session' => 's'], $input->cookies);
        self::assertSame(['note' => 'n'], $input->body);
        self::assertFalse($input->textual);
    }

    /**
     * @throws UnreadableInput
     */
    public function testAFormOfPsrWithFiles(): void
    {
        $file = new UploadedFile(Stream::create('x'), 1, UPLOAD_ERR_OK, 'a.txt');
        $request = (new ServerRequest('POST', '/', ['Content-Type' => 'multipart/form-data; boundary=x']))
            ->withParsedBody(['chat_id' => '5'])
            ->withUploadedFiles(['p1' => $file])
        ;
        $input = Input::ofPsr($request);

        self::assertSame(['chat_id' => '5', 'p1' => $file], $input->body);
        self::assertTrue($input->textual);
        self::assertSame(['p1' => $file], $input->files);
        self::assertSame([], $input->path);
    }

    /**
     * @throws UnreadableInput
     */
    public function testAFormOfPsrNotParsed(): void
    {
        $request = (new ServerRequest('POST', '/', ['Content-Type' => 'application/x-www-form-urlencoded']))->withParsedBody(null);

        self::assertSame([], Input::ofPsr($request)->body);
    }

    /**
     * @throws UnreadableInput
     */
    public function testADecoderOfYoursForPsr(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/csv'], 'a;b');
        $decoders = (new Decoders())->with('text/csv', new Fixtures\Csv());

        self::assertSame(['a', 'b'], Input::ofPsr($request, decoders: $decoders)->body);
    }

    /**
     * @throws UnreadableInput
     */
    public function testAResponseOfPsr(): void
    {
        $input = Input::ofPsrResponse(new Response(200, ['Content-Type' => 'application/json', 'X-Rate' => '5'], '{"id": 1}'));

        self::assertSame(['content-type' => ['application/json'], 'x-rate' => ['5']], $input->headers);
        self::assertSame(['id' => 1], $input->body);
        self::assertFalse($input->textual);
        self::assertTrue(Input::ofPsrResponse(new Response(200, ['Content-Type' => 'text/plain'], 'hi'))->textual);
    }

    /**
     * @throws UnreadableInput
     * @throws TransportExceptionInterface
     * @throws HttpExceptionInterface
     */
    public function testAResponseOfSymfonyHttpClient(): void
    {
        $input = Input::ofClient(new Fixtures\ClientResponse(404, ['content-type' => ['application/problem+json'], 'x-rate' => ['5']], '{"title": "No"}'));

        self::assertSame(['content-type' => ['application/problem+json'], 'x-rate' => ['5']], $input->headers);
        self::assertSame(['title' => 'No'], $input->body);
        self::assertSame('a,b', Input::ofClient(new Fixtures\ClientResponse(200, ['content-type' => ['text/plain']], 'a,b'))->body);
        self::assertSame('a', Input::ofClient(new Fixtures\ClientResponse(200, [], 'a'))->body);
    }
}
