<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Formats\Form;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Formats\Multipart;
use EugeneErg\AssertHttp\Formats\Text;
use LogicException;
use Nyholm\Psr7\Stream;
use Nyholm\Psr7\UploadedFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SplFileInfo;
use EugeneErg\AssertHttp\Encoder;
use EugeneErg\AssertHttp\Files;
use Stringable;
use stdClass;
use EugeneErg\AssertHttp\UnreadableInput;
use Override;
use RuntimeException;

/**
 * @internal
 */
#[CoversClass(Json::class)]
#[CoversClass(Form::class)]
#[CoversClass(Text::class)]
#[CoversClass(Multipart::class)]
#[CoversClass(Files::class)]
final class FormatsTest extends TestCase
{
    public function testJson(): void
    {
        self::assertSame('{"a":1.0,"b":"é/","c":[true,null]}', (new Json())->encode(['a' => 1.0, 'b' => 'é/', 'c' => [true, null]]));
        self::assertSame('application/json', (new Json())->type());
    }

    /**
     * @param class-string<Encoder> $encoder
     */
    #[DataProvider('provideNotWrittenCases')]
    public function testNotWritten(string $encoder, mixed $data, string $message): void
    {
        $this->expectExceptionObject(new LogicException($message));

        (new $encoder())->encode($data);
    }

    /**
     * @return iterable<string, array{class-string<Encoder>, mixed, string}>
     */
    public static function provideNotWrittenCases(): iterable
    {
        yield 'a file in JSON' => [Json::class, ['a' => [new SplFileInfo(__FILE__)]], 'A file cannot be written in JSON: send it as multipart/form-data.'];

        yield 'not UTF-8 in JSON' => [Json::class, "\xB1", 'Not to be written in JSON: Malformed UTF-8 characters, possibly incorrectly encoded'];

        yield 'a file in a form' => [Form::class, ['a' => new SplFileInfo(__FILE__)], 'A file cannot be written in a form: send it as multipart/form-data.'];

        yield 'an array as text' => [Text::class, [], 'Text is a string, not array.'];

        yield 'an object in a form of parts' => [Multipart::class, ['a' => new stdClass()], 'A field of a form is a string, not stdClass.'];
    }

    public function testForm(): void
    {
        self::assertSame('a=1&b=0&c%5B0%5D=x%20y&e=1.5', (new Form())->encode(['a' => true, 'b' => false, 'c' => ['x y'], 'd' => null, 'e' => 1.5]));
        self::assertSame('', (new Form())->encode('text'));
        self::assertSame('application/x-www-form-urlencoded', (new Form())->type());
    }

    /**
     * @throws UnreadableInput
     */
    public function testText(): void
    {
        $text = new Text();

        self::assertSame(['a b', 'a b', '5', '1.5', 'x'], [$text->decode('a b'), $text->encode('a b'), $text->encode(5), $text->encode(1.5), $text->encode(new class implements Stringable {
            #[Override]
            public function __toString(): string
            {
                return 'x';
            }
        })]);
        self::assertTrue($text->textual());
        self::assertSame('text/plain; charset=utf-8', $text->type());
    }

    public function testMultipart(): void
    {
        $png = __DIR__ . '/Fixtures/pixel.png';
        $parts = new Multipart('B', static fn(object $file): ?string => $file instanceof Fixtures\Sent ? $file->original : null);
        $content = $parts->encode([
            'a' => true,
            'b' => false,
            'n' => null,
            'say "hi"' => ['x' => 1.5],
            'plain' => new SplFileInfo($png),
            'sent' => new Fixtures\Sent($png, 'photo.png'),
            'psr' => new UploadedFile(Stream::create('text'), 4, UPLOAD_ERR_OK, 'a.txt', 'text/plain'),
            'bare' => new UploadedFile(Stream::create('x'), 1, UPLOAD_ERR_OK),
        ]);
        $pixel = (string) file_get_contents($png);

        self::assertSame(
            "--B\r\nContent-Disposition: form-data; name=\"a\"\r\n\r\n1\r\n"
            . "--B\r\nContent-Disposition: form-data; name=\"b\"\r\n\r\n0\r\n"
            . "--B\r\nContent-Disposition: form-data; name=\"say %22hi%22[x]\"\r\n\r\n1.5\r\n"
            . "--B\r\nContent-Disposition: form-data; name=\"plain\"; filename=\"pixel.png\"\r\nContent-Type: image/png\r\n\r\n{$pixel}\r\n"
            . "--B\r\nContent-Disposition: form-data; name=\"sent\"; filename=\"photo.png\"\r\nContent-Type: image/png\r\n\r\n{$pixel}\r\n"
            . "--B\r\nContent-Disposition: form-data; name=\"psr\"; filename=\"a.txt\"\r\nContent-Type: text/plain\r\n\r\ntext\r\n"
            . "--B\r\nContent-Disposition: form-data; name=\"bare\"; filename=\"file\"\r\nContent-Type: application/octet-stream\r\n\r\nx\r\n"
            . "--B--\r\n",
            $content,
        );
        self::assertSame('multipart/form-data; boundary=B', $parts->type());
        self::assertSame("--B\r\nContent-Disposition: form-data; name=\"a%0D%0Ab\"\r\n\r\nx\r\n--B--\r\n", $parts->encode(["a\r\nb" => 'x']));
        self::assertSame("--B--\r\n", $parts->encode('text'));
        self::assertSame("--B\r\nContent-Disposition: form-data; name=\"0\"\r\n\r\nx\r\n--B--\r\n", $parts->encode(['x']));
        self::assertStringContainsString('filename="pixel.png"', (new Multipart('B'))->encode(['f' => new Fixtures\Sent($png, 'photo.png')]));
        self::assertTrue(Files::is(new SplFileInfo(__FILE__)));
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (new Multipart())->boundary);
        self::assertNotSame((new Multipart())->boundary, (new Multipart())->boundary);
    }

    /**
     * @throws RuntimeException
     */
    public function testAFileMovedAlready(): void
    {
        $file = new UploadedFile(Stream::create('x'), 1, UPLOAD_ERR_OK);
        $file->moveTo(sys_get_temp_dir() . '/assert-http-moved');

        try {
            $this->expectExceptionObject(new LogicException('An uploaded file moved already cannot be sent.'));
            (new Multipart('B'))->encode(['f' => $file]);
        } finally {
            @unlink(sys_get_temp_dir() . '/assert-http-moved');
        }
    }
}
