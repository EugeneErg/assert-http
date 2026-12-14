<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Location;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Style;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Resolvers\Attachments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use EugeneErg\AssertHttp\Parameters;
use Closure;
use SplFileInfo;
use EugeneErg\AssertHttp\Files;

/**
 * @internal
 */
#[CoversClass(Location::class)]
#[CoversClass(Path::class)]
#[CoversClass(Query::class)]
#[CoversClass(Header::class)]
#[CoversClass(Cookie::class)]
#[CoversClass(Attachments::class)]
#[UsesClass(Input::class)]
#[UsesClass(Parameters::class)]
#[UsesClass(Files::class)]
final class AttributesTest extends TestCase
{
    /**
     * The defaults of OpenAPI: explode for the form style only.
     *
     * @param Closure(): Location $location
     */
    #[DataProvider('provideLocationsCases')]
    public function testLocations(Closure $location, string $in, Style $style, bool $explode): void
    {
        $location = $location();

        self::assertSame([$in, $style, $explode, null], [$location->in(), $location->style, $location->explode, $location->name]);
    }

    /**
     * @return iterable<string, array{Closure(): Location, string, Style, bool}>
     */
    public static function provideLocationsCases(): iterable
    {
        yield 'path' => [static fn(): Location => new Path(), 'path', Style::Simple, false];

        yield 'query' => [static fn(): Location => new Query(), 'query', Style::Form, true];

        yield 'query, not exploded' => [static fn(): Location => new Query(explode: false), 'query', Style::Form, false];

        yield 'query, deep' => [static fn(): Location => new Query(style: Style::DeepObject), 'query', Style::DeepObject, false];

        yield 'header' => [static fn(): Location => new Header(), 'header', Style::Simple, false];

        yield 'header, exploded' => [static fn(): Location => new Header(explode: true), 'header', Style::Simple, true];

        yield 'cookie' => [static fn(): Location => new Cookie(), 'cookie', Style::Form, false];

        yield 'cookie, exploded' => [static fn(): Location => new Cookie(explode: true), 'cookie', Style::Form, true];
    }

    public function testAName(): void
    {
        self::assertSame('X-Id', (new Header('X-Id'))->name);
    }

    public function testAttachments(): void
    {
        $input = new Input(body: ['part' => 'text', 'photo' => 'not the file'], files: ['photo' => 'file']);

        self::assertSame(
            [['a' => 'file', 'b' => 'text', 'c' => 'attach://none', 'd' => 5, 'e' => 'photo'], 'file'],
            (new Attachments())->resolve([['a' => 'attach://photo', 'b' => 'attach://part', 'c' => 'attach://none', 'd' => 5, 'e' => 'photo'], 'attach://photo'], $input),
        );
        self::assertSame('attach://photo', (new Attachments())->resolve('attach://photo', new Input(body: 'text')));
    }

    public function testAttachmentsBack(): void
    {
        $file = new SplFileInfo(__FILE__);
        $other = new SplFileInfo(__DIR__);

        self::assertSame(
            [[['a' => 'attach://media_0_a', 'b' => 'text', 'c' => [5, 'attach://media_0_c_1']]], ['media_0_a' => $file, 'media_0_c_1' => $other]],
            (new Attachments())->refer([['a' => $file, 'b' => 'text', 'c' => [5, $other]]], 'media'),
        );
        self::assertSame(['attach://photo', ['photo' => $file]], (new Attachments())->refer($file, 'photo'));
        self::assertSame(['text', []], (new Attachments())->refer('text', 'photo'));
    }
}
