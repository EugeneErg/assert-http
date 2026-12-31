<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use BackedEnum;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Attributes\Constraint;
use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\Type;
use ReflectionParameter;
use ReflectionProperty;

/**
 * Strings of a request in the types of the fields they are for.
 *
 * Of several classes a value may be, it is typed for the one it has the least wrong for. The classes of a union inside
 * are asked by each class outside: what is made of a place is kept, or the work would double at every level.
 *
 * @internal
 */
final class Typing
{
    private const string INTEGER = '/^-?(0|[1-9]\d*)$/';

    private const string NUMBER = '/^-?(0|[1-9]\d*)(\.\d+)?([eE][-+]?\d+)?$/';

    /** @var array<string, array<string, array<array-key, mixed>>> what is made of an array, by its place and the classes it may be of */
    private array $made = [];

    /**
     * A value of the request in the type of the member: strings to the scalars it takes, an array to the fields
     * of its class or to the elements its #[Each] names.
     *
     * @param string $place of the value: the keys to it, each serialized, for no key to look like two
     */
    public function typed(mixed $value, ReflectionParameter|ReflectionProperty $member, string $place = ''): mixed
    {
        $read = FromData::takes($member);

        if ($read !== null) {
            // the property names what reads it: the value is of the type that takes
            return $this->typed($value, $read, $place);
        }

        $type = $member->getType();
        $names = Fields::names($type, $member->getDeclaringClass()?->name);

        if (\is_string($value)) {
            return self::scalar($value, $names, $type === null || $type->allowsNull());
        }

        if (!\is_array($value)) {
            return $value;
        }

        $classes = self::classes($names);

        if ($classes !== []) {
            return $this->object($value, $classes, $place);
        }

        foreach ($member->getAttributes(Each::class) as $attribute) {
            return $this->elements($value, $attribute->newInstance()->rules, $place);
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed>      $data
     * @param non-empty-list<class-string> $classes
     *
     * @return array<array-key, mixed>
     */
    private function object(array $data, array $classes, string $place): array
    {
        return \count($classes) === 1
            ? $this->fields($data, $classes[0], $place)
            : $this->made[$place][implode('|', $classes)] ??= $this->nearest($data, $classes, $place);
    }

    /**
     * @param array<array-key, mixed>      $data
     * @param non-empty-list<class-string> $classes
     *
     * @return array<array-key, mixed>
     */
    private function nearest(array $data, array $classes, string $place): array
    {
        $made = [];

        foreach ($classes as $class) {
            $typed = $this->fields($data, $class, $place);
            // inspected, not checked: no question of known() is asked twice
            $made[] = [\count(Assert::inspect($class, $typed)->violations), $typed];
        }

        // of equal ones the first stays the first
        usort($made, static fn(array $one, array $other): int => $one[0] <=> $other[0]);

        return $made[0][1];
    }

    /**
     * @param array<array-key, mixed> $data
     * @param class-string            $class
     *
     * @return array<array-key, mixed>
     */
    private function fields(array $data, string $class, string $place): array
    {
        foreach (Fields::of($class) as [$key, $member]) {
            if (\array_key_exists($key, $data)) {
                $data[$key] = $this->typed($data[$key], $member, self::under($place, $key));
            }
        }

        return $data;
    }

    /**
     * @param array<array-key, mixed>                 $elements
     * @param non-empty-list<class-string|Constraint> $rules
     *
     * @return array<array-key, mixed>
     */
    private function elements(array $elements, array $rules, string $place): array
    {
        $names = [];
        $inner = null;

        foreach ($rules as $rule) {
            if ($rule instanceof Each) {
                $inner = $rule->rules;
            } elseif (\is_string($rule)) {
                $names[] = $rule;
            } elseif ($rule instanceof FromData) {
                array_push($names, ...Fields::names(FromData::takes($rule)->getType()));
            } elseif ($rule instanceof Type) {
                array_push($names, ...explode('|', $rule->type));
            }
        }

        $nullable = \in_array('null', $names, true);
        $classes = self::classes($names);

        foreach ($elements as $key => $element) {
            $elements[$key] = match (true) {
                \is_string($element) => self::scalar($element, $names, $nullable),
                \is_array($element) && $classes !== [] => $this->object($element, $classes, self::under($place, $key)),
                \is_array($element) && $inner !== null => $this->elements($element, $inner, self::under($place, $key)),
                default => $element,
            };
        }

        return $elements;
    }

    private static function under(string $place, int|string $key): string
    {
        return \sprintf('%s%s', $place, serialize($key));
    }

    /**
     * @param list<string> $names
     *
     * @return list<class-string>
     */
    private static function classes(array $names): array
    {
        $classes = [];

        foreach ($names as $name) {
            if (Fields::buildable($name)) {
                $classes[] = $name;
            }
        }

        return $classes;
    }

    /**
     * The types a string is made for a member of the type: of a class with a method of #[FromData], those it takes.
     *
     * @return non-empty-list<string>
     */
    private static function read(string $name): array
    {
        $names = class_exists($name) ? Fields::names(FromData::takes($name)?->getType()) : [];

        return $names === [] ? [$name] : $names;
    }

    /**
     * @param list<string> $names
     */
    private static function scalar(string $value, array $names, bool $nullable): mixed
    {
        // a class read from one value: what its method takes
        $names = array_merge(...array_map(static fn(string $name): array => self::read($name), $names));
        $kinds = [];

        foreach ($names as $name) {
            // an enum of ints takes the int of a case; one of strings, its string
            $kinds[] = is_a($name, BackedEnum::class, true) ? (\is_int(($name::cases()[0] ?? null)?->value) ? 'int' : 'string') : $name;
        }

        return match (true) {
            $kinds === [] || \in_array('string', $kinds, true) || \in_array('mixed', $kinds, true) => $value,
            $value === '' && $nullable => null,
            (\in_array('int', $kinds, true) || \in_array('float', $kinds, true)) && preg_match(self::INTEGER, $value) === 1 && filter_var($value, FILTER_VALIDATE_INT) !== false => (int) $value,
            \in_array('float', $kinds, true) && preg_match(self::NUMBER, $value) === 1 => (float) $value,
            array_intersect($kinds, ['bool', 'true', 'false']) !== [] && ($value === 'true' || $value === '1') => true,
            array_intersect($kinds, ['bool', 'true', 'false']) !== [] && ($value === 'false' || $value === '0') => false,
            default => $value,
        };
    }
}
