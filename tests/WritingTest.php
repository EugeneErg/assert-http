<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Attributes\Style;
use EugeneErg\AssertHttp\Parameters;
use EugeneErg\AssertHttp\Writing;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The examples of the styles in the specification of OpenAPI, written, and read back as they were.
 *
 * @internal
 */
#[CoversClass(Writing::class)]
#[UsesClass(Parameters::class)]
final class WritingTest extends TestCase
{
    private const array LIST = [3, 4, 5];

    private const array OBJECT = ['role' => 'admin', 'firstName' => 'Alex'];

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideQueryCases')]
    public function testQuery(Style $style, bool $explode, mixed $value, array $expected): void
    {
        $written = Writing::query('id', $style, $explode, $value);
        $shape = \is_array($value) ? (array_is_list($value) ? Parameters::LIST : Parameters::MAP) : Parameters::SCALAR;

        self::assertSame($expected, $written);
        self::assertSame(self::strings($value), Parameters::query(Parameters::pairs(implode('&', $written)), 'id', $style, $explode, $shape));
    }

    /**
     * @return iterable<string, array{Style, bool, mixed, list<string>}>
     */
    public static function provideQueryCases(): iterable
    {
        yield 'form' => [Style::Form, true, 5, ['id=5']];

        yield 'form, true' => [Style::Form, true, true, ['id=true']];

        yield 'form, encoded' => [Style::Form, true, 'a b&c', ['id=a%20b%26c']];

        yield 'form, a list' => [Style::Form, false, self::LIST, ['id=3,4,5']];

        yield 'form, a list exploded' => [Style::Form, true, self::LIST, ['id=3', 'id=4', 'id=5']];

        yield 'form, an object' => [Style::Form, false, self::OBJECT, ['id=role,admin,firstName,Alex']];

        yield 'form, an object exploded' => [Style::Form, true, self::OBJECT, ['role=admin', 'firstName=Alex']];

        yield 'space delimited' => [Style::SpaceDelimited, false, self::LIST, ['id=3%204%205']];

        yield 'pipe delimited' => [Style::PipeDelimited, false, self::LIST, ['id=3|4|5']];

        yield 'deep object' => [Style::DeepObject, true, self::OBJECT, ['id%5Brole%5D=admin', 'id%5BfirstName%5D=Alex']];

        yield 'an encoded name of an object' => [Style::Form, false, ['a b' => 'c'], ['id=a%20b,c']];
    }

    public function testNullsAreLeftOut(): void
    {
        self::assertSame(['id=3', 'id=5'], Writing::query('id', Style::Form, true, [3, null, 5]));
        self::assertSame('3,5', Writing::segment('id', Style::Simple, false, [3, null, 5]));
    }

    #[DataProvider('provideSegmentCases')]
    public function testSegment(Style $style, bool $explode, mixed $value, string $expected): void
    {
        $shape = \is_array($value) ? (array_is_list($value) ? Parameters::LIST : Parameters::MAP) : Parameters::SCALAR;

        self::assertSame($expected, Writing::segment('id', $style, $explode, $value));
        self::assertSame(self::strings($value), Parameters::segment(rawurldecode($expected), 'id', $style, $explode, $shape));
    }

    /**
     * @return iterable<string, array{Style, bool, mixed, string}>
     */
    public static function provideSegmentCases(): iterable
    {
        yield 'simple' => [Style::Simple, false, 5, '5'];

        yield 'simple, encoded' => [Style::Simple, false, 'a/b', 'a%2Fb'];

        yield 'simple, a list' => [Style::Simple, false, self::LIST, '3,4,5'];

        yield 'simple, a list exploded' => [Style::Simple, true, self::LIST, '3,4,5'];

        yield 'simple, an object' => [Style::Simple, false, self::OBJECT, 'role,admin,firstName,Alex'];

        yield 'simple, an object exploded' => [Style::Simple, true, self::OBJECT, 'role=admin,firstName=Alex'];

        yield 'label' => [Style::Label, false, 5, '.5'];

        yield 'label, a list' => [Style::Label, false, self::LIST, '.3,4,5'];

        yield 'label, a list exploded' => [Style::Label, true, self::LIST, '.3.4.5'];

        yield 'label, an object' => [Style::Label, false, self::OBJECT, '.role,admin,firstName,Alex'];

        yield 'label, an object exploded' => [Style::Label, true, self::OBJECT, '.role=admin.firstName=Alex'];

        yield 'matrix' => [Style::Matrix, false, 5, ';id=5'];

        yield 'matrix, a list' => [Style::Matrix, false, self::LIST, ';id=3,4,5'];

        yield 'matrix, a list exploded' => [Style::Matrix, true, self::LIST, ';id=3;id=4;id=5'];

        yield 'matrix, an object' => [Style::Matrix, false, self::OBJECT, ';id=role,admin,firstName,Alex'];

        yield 'matrix, an object exploded' => [Style::Matrix, true, self::OBJECT, ';role=admin;firstName=Alex'];

        yield 'an encoded name of an object' => [Style::Simple, false, ['a/b' => 'c'], 'a%2Fb,c'];
    }

    public function testHeadersAndCookies(): void
    {
        self::assertSame(
            ['a b', '3,4', 'role,admin', 'role=admin', 'false'],
            [Writing::header('a b', false), Writing::header([3, 4], false), Writing::header(['role' => 'admin'], false), Writing::header(['role' => 'admin'], true), Writing::header(false, false)],
        );
        self::assertSame(['a b', '3,4', 'role,admin', '1.5'], [Writing::cookie('a b'), Writing::cookie([3, 4]), Writing::cookie(['role' => 'admin']), Writing::cookie(1.5)]);
    }

    public function testNotAParameter(): void
    {
        $this->expectExceptionObject(new LogicException('A parameter is a string, a number or a bool, not array.'));

        Writing::query('id', Style::Form, true, [[1]]);
    }

    /**
     * @return array<array-key, string>|string
     */
    private static function strings(mixed $value): array|string
    {
        return \is_array($value) ? array_map(Writing::text(...), $value) : Writing::text($value);
    }
}
