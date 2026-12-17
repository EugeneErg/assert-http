<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use PhpToken;

/**
 * The namespace of a line of PHP code and the classes imported there: what a name of a class in a PHPDoc there
 * stands for.
 *
 * @internal
 */
final readonly class Imports
{
    /**
     * @param array<string, string> $classes by their alias, in small letters
     */
    private function __construct(
        public string $namespace,
        public array $classes,
    ) {}

    /**
     * The imports of a line of code: of the namespace it is in, those before it. Imports of functions and constants,
     * traits a class uses and variables a closure uses are not of classes.
     */
    public static function of(string $code, int $line): self
    {
        $namespace = '';
        $classes = [];
        $depth = 0;
        $base = 0;
        $state = null;
        $use = self::use();

        // the code up to the line
        foreach (PhpToken::tokenize(implode("\n", \array_slice(explode("\n", $code), 0, $line))) as $token) {
            if ($token->is(T_WHITESPACE)) {
                continue;
            }

            if ($state === 'namespace') {
                if ($token->is([T_STRING, T_NAME_QUALIFIED])) {
                    $namespace = $token->text;
                } elseif ($token->text === ';' || $token->text === '{') {
                    $state = null;
                    $base = $token->text === '{' ? 1 : 0;
                    $depth = $base;
                }

                continue;
            }

            if ($state === 'use') {
                if ($token->is([T_FUNCTION, T_CONST])) {
                    $use['skip'] = true;
                } elseif ($token->is(T_AS)) {
                    $use['as'] = true;
                } elseif ($token->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                    $use[$use['as'] ? 'alias' : 'name'] = ltrim($token->text, '\\');
                } elseif ($token->text === '{') {
                    [$use['prefix'], $use['name']] = [$use['name'] . '\\', null];
                } elseif (\in_array($token->text, [',', '}', ';'], true)) {
                    if (!$use['skip'] && $use['name'] !== null) {
                        $class = $use['prefix'] . $use['name'];
                        $classes[strtolower($use['alias'] ?? self::short($class))] = $class;
                    }

                    $use = $token->text === ';' ? self::use() : self::use($use['prefix'], $use['skip']);
                    $state = $token->text === ';' ? null : 'use';
                }

                continue;
            }

            // "{$x}" opens by "{" too
            if ($token->text === '{' || $token->is(T_DOLLAR_OPEN_CURLY_BRACES)) {
                ++$depth;
            } elseif ($token->text === '}') {
                --$depth;
            } elseif ($token->is(T_NAMESPACE) && $depth === 0) {
                [$state, $namespace, $classes] = ['namespace', '', []];
            } elseif ($token->is(T_USE) && $depth === $base) {
                $state = 'use';
            }
        }

        return new self($namespace, $classes);
    }

    /**
     * A name of a class as the code there says it: fully qualified, imported, or of its namespace.
     */
    public function resolve(string $name): string
    {
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        $at = strpos($name, '\\');
        $imported = $this->classes[strtolower($at === false ? $name : substr($name, 0, $at))] ?? null;

        if ($imported !== null) {
            return $at === false ? $imported : $imported . substr($name, $at);
        }

        return $this->namespace === '' ? $name : $this->namespace . '\\' . $name;
    }

    /**
     * @return array{prefix: string, name: ?string, alias: ?string, as: bool, skip: bool}
     */
    private static function use(string $prefix = '', bool $skip = false): array
    {
        return ['prefix' => $prefix, 'name' => null, 'alias' => null, 'as' => false, 'skip' => $skip];
    }

    private static function short(string $class): string
    {
        $at = strrpos($class, '\\');

        return $at === false ? $class : substr($class, $at + 1);
    }
}
