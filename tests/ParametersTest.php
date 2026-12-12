<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Attributes\Style;
use EugeneErg\AssertHttp\Parameters;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The examples of the styles in the specification of OpenAPI: 5, [3, 4, 5] and {role: admin, firstName: Alex}.
 *
 * @internal
 */
#[CoversClass(Parameters::class)]
final class ParametersTest extends TestCase
{
    /**
     * @param Parameters::*                        $shape
     * @param null|array<array-key, string>|string $expected
     */
    #[DataProvider('provideQueryCases')]
    public function testQuery(string $query, Style $style, bool $explode, int $shape, array|string|null $expected): void
    {
        self::assertSame($expected, Parameters::query(Parameters::pairs($query), 'id', $style, $explode, $shape));
    }

    /**
     * @return iterable<string, array{string, Style, bool, Parameters::*, null|array<array-key, string>|string}>
     */
    public static function provideQueryCases(): iterable
    {
        $object = ['role' => 'admin', 'firstName' => 'Alex'];

        yield 'form, one value' => ['id=5', Style::Form, true, Parameters::SCALAR, '5'];

        yield 'form, the first of two' => ['id=5&id=6', Style::Form, true, Parameters::SCALAR, '5'];

        yield 'form, a list' => ['id=3,4,5', Style::Form, false, Parameters::LIST, ['3', '4', '5']];

        yield 'form, a list exploded' => ['id=3&id=4&id=5', Style::Form, true, Parameters::LIST, ['3', '4', '5']];

        yield 'form, a list the way of PHP' => ['id[]=3&id[]=4', Style::Form, true, Parameters::LIST, ['3', '4']];

        yield 'form, a value the way of PHP is not one' => ['id[]=3', Style::Form, true, Parameters::SCALAR, null];

        yield 'form, an empty list' => ['id=', Style::Form, false, Parameters::LIST, []];

        yield 'form, an object' => ['id=role,admin,firstName,Alex', Style::Form, false, Parameters::MAP, $object];

        yield 'form, an object with a name and no value' => ['id=role', Style::Form, false, Parameters::MAP, ['role' => '']];

        yield 'form, an object exploded' => ['role=admin&firstName=Alex', Style::Form, true, Parameters::MAP, $object];

        yield 'form, no object exploded' => ['', Style::Form, true, Parameters::MAP, null];

        yield 'space delimited' => ['id=3%204%205', Style::SpaceDelimited, false, Parameters::LIST, ['3', '4', '5']];

        yield 'space delimited, a plus' => ['id=3+4', Style::SpaceDelimited, false, Parameters::LIST, ['3', '4']];

        yield 'pipe delimited' => ['id=3|4|5', Style::PipeDelimited, false, Parameters::LIST, ['3', '4', '5']];

        yield 'deep object' => ['id%5Brole%5D=admin&id[firstName]=Alex&other=1', Style::DeepObject, true, Parameters::MAP, $object];

        yield 'deep object, none' => ['ids[role]=admin', Style::DeepObject, true, Parameters::MAP, null];

        yield 'missing' => ['other=5', Style::Form, true, Parameters::SCALAR, null];

        yield 'a name with no value' => ['id&other=1', Style::Form, true, Parameters::SCALAR, ''];

        yield 'empty parts' => ['&&id=5&', Style::Form, true, Parameters::SCALAR, '5'];

        yield 'an equals sign in the value' => ['id=a=b', Style::Form, true, Parameters::SCALAR, 'a=b'];
    }

    public function testOneValue(): void
    {
        self::assertSame(['a', 'b'], Parameters::shaped('a;b', ';', Parameters::LIST));
    }

    /**
     * @param Parameters::*                   $shape
     * @param array<array-key, string>|string $expected
     */
    #[DataProvider('provideSegmentCases')]
    public function testSegment(string $text, Style $style, bool $explode, int $shape, array|string $expected): void
    {
        self::assertSame($expected, Parameters::segment($text, 'id', $style, $explode, $shape));
    }

    /**
     * @return iterable<string, array{string, Style, bool, Parameters::*, array<array-key, string>|string}>
     */
    public static function provideSegmentCases(): iterable
    {
        $object = ['role' => 'admin', 'firstName' => 'Alex'];

        yield 'simple' => ['5', Style::Simple, false, Parameters::SCALAR, '5'];

        yield 'simple, a list' => ['3,4,5', Style::Simple, false, Parameters::LIST, ['3', '4', '5']];

        yield 'simple, a list exploded' => ['3,4,5', Style::Simple, true, Parameters::LIST, ['3', '4', '5']];

        yield 'simple, an object' => ['role,admin,firstName,Alex', Style::Simple, false, Parameters::MAP, $object];

        yield 'simple, an object exploded' => ['role=admin,firstName=Alex', Style::Simple, true, Parameters::MAP, $object];

        yield 'simple, an empty object exploded' => ['', Style::Simple, true, Parameters::MAP, []];

        yield 'simple, an exploded name with no value' => ['role', Style::Simple, true, Parameters::MAP, ['role' => '']];

        yield 'label' => ['.5', Style::Label, false, Parameters::SCALAR, '5'];

        yield 'label, a list' => ['.3,4,5', Style::Label, false, Parameters::LIST, ['3', '4', '5']];

        yield 'label, a list exploded' => ['.3.4.5', Style::Label, true, Parameters::LIST, ['3', '4', '5']];

        yield 'label, an object' => ['.role,admin,firstName,Alex', Style::Label, false, Parameters::MAP, $object];

        yield 'label, an object exploded' => ['.role=admin.firstName=Alex', Style::Label, true, Parameters::MAP, $object];

        yield 'label, no dot' => ['5', Style::Label, false, Parameters::SCALAR, '5'];

        yield 'matrix' => [';id=5', Style::Matrix, false, Parameters::SCALAR, '5'];

        yield 'matrix, exploded one value' => [';id=5', Style::Matrix, true, Parameters::SCALAR, '5'];

        yield 'matrix, a list' => [';id=3,4,5', Style::Matrix, false, Parameters::LIST, ['3', '4', '5']];

        yield 'matrix, a list exploded' => [';id=3;id=4;id=5', Style::Matrix, true, Parameters::LIST, ['3', '4', '5']];

        yield 'matrix, an object' => [';id=role,admin,firstName,Alex', Style::Matrix, false, Parameters::MAP, $object];

        yield 'matrix, an object exploded' => [';role=admin;firstName=Alex', Style::Matrix, true, Parameters::MAP, $object];

        yield 'matrix, another name' => [';other=5', Style::Matrix, false, Parameters::SCALAR, 'other=5'];

        yield 'matrix, a longer name' => [';idx=5', Style::Matrix, false, Parameters::SCALAR, 'idx=5'];

        yield 'matrix, no semicolon' => ['id=5', Style::Matrix, false, Parameters::SCALAR, '5'];
    }
}
