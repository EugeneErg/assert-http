<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Imports;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Imports::class)]
final class ImportsTest extends TestCase
{
    /**
     * @param array<string, string> $classes
     */
    #[DataProvider('provideImportsCases')]
    public function testImports(string $code, string $namespace, array $classes): void
    {
        $lines = substr_count($code, "\n") + 1;
        $imports = Imports::of($code, $lines);

        self::assertSame([$namespace, $classes], [$imports->namespace, $imports->classes]);
    }

    /**
     * @return iterable<string, array{string, string, array<string, string>}>
     */
    public static function provideImportsCases(): iterable
    {
        yield 'nothing' => ["<?php\nclass A {}", '', []];

        yield 'a namespace and imports' => ["<?php\nnamespace App\\Http;\nuse App\\Errors\\Gone;\nuse \\App\\Errors\\Lost as Away;\nclass A {}", 'App\Http', ['gone' => 'App\Errors\Gone', 'away' => 'App\Errors\Lost']];

        yield 'a short namespace, a class of the root' => ["<?php\nnamespace App;\nuse Exception;\nclass A {}", 'App', ['exception' => 'Exception']];

        yield 'a group' => ["<?php\nnamespace App;\nuse App\\Errors\\{Gone, Lost as Away, Deep\\Down};\nclass A {}", 'App', ['gone' => 'App\Errors\Gone', 'away' => 'App\Errors\Lost', 'down' => 'App\Errors\Deep\Down']];

        yield 'several in one' => ["<?php\nuse A\\B, C\\D as E;\n", '', ['b' => 'A\B', 'e' => 'C\D']];

        yield 'functions and constants' => ["<?php\nuse function strlen;\nuse const PHP_EOL, E_ALL;\nuse function App\\{f, g};\nuse App\\Gone;\n", '', ['gone' => 'App\Gone']];

        yield 'traits and closures' => ["<?php\nnamespace App;\nuse App\\Gone;\nclass A {\n    use T;\n    function f() { \$g = function () use (\$x) {}; \$s = \"{\$x} \${x}\"; }\n}\nuse App\\Late; // a comment\n", 'App', ['gone' => 'App\Gone', 'late' => 'App\Late']];

        yield 'comments and whitespace' => ["<?php\nnamespace /* in */ App ; /* here */\nuse\tApp\\Gone  as  Away ;\n", 'App', ['away' => 'App\Gone']];

        yield 'two namespaces' => ["<?php\nnamespace A;\nuse A\\Gone;\nnamespace B;\nuse B\\Lost;\nclass C {}", 'B', ['lost' => 'B\Lost']];

        yield 'bracketed namespaces' => ["<?php\nnamespace A {\n    use A\\Gone;\n    class C { use T; }\n}\nnamespace B {\n    use B\\Lost;\n    class D {}\n}", 'B', ['lost' => 'B\Lost']];

        yield 'a global bracketed namespace' => ["<?php\nnamespace {\n    use A\\Gone;\n}", '', ['gone' => 'A\Gone']];
    }

    public function testOnlyTheLinesBefore(): void
    {
        $code = "<?php\nnamespace A;\nuse A\\Gone;\nclass C {\n}\nuse A\\Lost;\n";

        self::assertSame(['gone' => 'A\Gone'], Imports::of($code, 5)->classes);
        self::assertSame(['gone' => 'A\Gone', 'lost' => 'A\Lost'], Imports::of($code, 6)->classes);
    }

    #[DataProvider('provideResolvedCases')]
    public function testResolved(string $code, string $name, string $class): void
    {
        self::assertSame($class, Imports::of($code, 10)->resolve($name));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideResolvedCases(): iterable
    {
        $app = "<?php\nnamespace App\\Http;\nuse App\\Errors;\nuse App\\Errors\\Gone as Away;\n";

        yield 'fully qualified' => [$app, '\Other\Gone', 'Other\Gone'];

        yield 'imported' => [$app, 'Away', 'App\Errors\Gone'];

        yield 'imported in other letters' => [$app, 'AWAY', 'App\Errors\Gone'];

        yield 'under an import' => [$app, 'Errors\Deep\Lost', 'App\Errors\Deep\Lost'];

        yield 'of the namespace' => [$app, 'Lost', 'App\Http\Lost'];

        yield 'under the namespace' => [$app, 'Deep\Lost', 'App\Http\Deep\Lost'];

        yield 'of no namespace' => ["<?php\n", 'Lost', 'Lost'];
    }
}
