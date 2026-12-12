<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Decoder;
use EugeneErg\AssertHttp\Decoders;
use EugeneErg\AssertHttp\Formats\Form;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\UnreadableInput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use PHPUnit\Framework\TestCase;
use EugeneErg\AssertHttp\Content;

/**
 * @internal
 */
#[CoversClass(Decoders::class)]
#[CoversClass(Content::class)]
#[CoversClass(Json::class)]
#[CoversClass(Form::class)]
final class DecodersTest extends TestCase
{
    /**
     * @param null|class-string<Decoder> $expected
     */
    #[DataProvider('provideTypesCases')]
    public function testTypes(string $contentType, ?string $expected): void
    {
        $decoder = (new Decoders())->of($contentType);

        self::assertSame($expected, $decoder === null ? null : $decoder::class);
    }

    /**
     * @return iterable<string, array{string, null|class-string<Decoder>}>
     */
    public static function provideTypesCases(): iterable
    {
        yield 'json' => ['application/json', Json::class];

        yield 'json with a charset' => ['Application/JSON ; charset=utf-8', Json::class];

        yield 'a kind of json' => ['application/problem+json', Json::class];

        yield 'a form' => ['application/x-www-form-urlencoded', Form::class];

        yield 'text' => ['text/plain', null];

        yield 'nothing' => ['', null];
    }

    public function testADecoderOfYours(): void
    {
        $xml = new class implements Decoder {
            #[Override]
            public function decode(string $text): mixed
            {
                return $text;
            }

            #[Override]
            public function textual(): bool
            {
                return true;
            }
        };
        $decoders = (new Decoders())->with('Application/XML', $xml);

        self::assertSame($xml, $decoders->of('application/xml'));
        self::assertInstanceOf(Json::class, $decoders->of('application/json'));
        self::assertSame($xml, (new Decoders(['application/json' => $xml]))->of('application/vnd+json'));
    }

    /**
     * @throws UnreadableInput
     */
    public function testJson(): void
    {
        self::assertSame(['a' => [1, 2.5, true, null]], (new Json())->decode('{"a": [1, 2.5, true, null]}'));
        self::assertFalse((new Json())->textual());
    }

    /**
     * @throws UnreadableInput
     */
    public function testNotJson(): void
    {
        $this->expectExceptionObject(new UnreadableInput('Not JSON: Syntax error'));

        (new Json())->decode('{');
    }

    /**
     * @throws UnreadableInput
     */
    public function testJsonDeep(): void
    {
        $this->expectExceptionObject(new UnreadableInput('Not JSON: Maximum stack depth exceeded'));

        (new Json())->decode(str_repeat('[', 513) . str_repeat(']', 513));
    }

    /**
     * @throws UnreadableInput
     */
    public function testForm(): void
    {
        self::assertSame(['a' => ['1', '2'], 'b' => 'x y'], (new Form())->decode('a[]=1&a[]=2&b=x+y'));
        self::assertTrue((new Form())->textual());
    }

    /**
     * @throws UnreadableInput
     */
    public function testABody(): void
    {
        $decoders = new Decoders();

        self::assertEquals(new Content(['a' => 1], false), $decoders->read('{"a": 1}', 'application/json'));
        self::assertEquals(new Content(['a' => '1'], true), $decoders->read('a=1', 'application/x-www-form-urlencoded'));
        self::assertEquals(new Content('hi', true), $decoders->read('hi', 'text/plain'));
        self::assertEquals(new Content(null, false), $decoders->read('', 'application/json'));
    }

    public function testFormsAServerParses(): void
    {
        self::assertSame(
            [true, true, true, false, false],
            array_map(Decoders::parsed(...), ['application/x-www-form-urlencoded', 'Multipart/Form-Data; boundary=x', 'APPLICATION/X-WWW-FORM-URLENCODED; charset=utf-8', 'application/json', 'text/multipart/form-data']),
        );
    }
}
