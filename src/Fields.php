<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use BackedEnum;
use DateTimeInterface;
use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\From;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\Keys;
use EugeneErg\Assert\Attributes\Type;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use EugeneErg\Assert\Attributes\Constraint;

/**
 * The fields of a class as Assert::hydrate() reads them, and the strings of a request made the types of the fields:
 * "5" an int, "true" a bool, "" null where null is taken. of() is for others to name the fields as Input does
 * (the bridge to OpenAPI); the rest is the package's own.
 */
final class Fields
{
    private const string INTEGER = '/^-?(0|[1-9]\d*)$/';

    private const string NUMBER = '/^-?(0|[1-9]\d*)(\.\d+)?([eE][-+]?\d+)?$/';

    /**
     * The fields of the class by name: the parameters of its constructor (with the attributes of the property
     * when promoted), then its other public properties.
     *
     * @param class-string $class
     *
     * @return array<string, array{int|string, ReflectionParameter|ReflectionProperty}> the key in the data and the
     *                                                                                  member that declares it
     */
    public static function of(string $class): array
    {
        $reflection = new ReflectionClass($class);
        $case = null;

        foreach ($reflection->getAttributes(Keys::class) as $attribute) {
            $case = $attribute->newInstance()->case;
        }

        $properties = [];

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (!$property->isStatic()) {
                $properties[$property->getName()] = $property;
            }
        }

        $members = [];

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $members[$parameter->getName()] = $properties[$parameter->getName()] ?? $parameter;
        }

        $members += $properties;
        $fields = [];

        foreach ($members as $name => $member) {
            $key = $case?->of($name) ?? $name;

            foreach ($member->getAttributes(From::class) as $attribute) {
                $key = $attribute->newInstance()->key;
            }

            $fields[$name] = [$key, $member];
        }

        return $fields;
    }

    /**
     * Whether the class refuses the keys of no field: #[Keys(extra: false)].
     *
     * @param class-string $class
     *
     * @internal
     */
    public static function closed(string $class): bool
    {
        foreach ((new ReflectionClass($class))->getAttributes(Keys::class) as $attribute) {
            return !$attribute->newInstance()->extra;
        }

        return false;
    }

    /**
     * A value of the request in the type of the member: strings to the scalars it takes, an array to the fields
     * of its class or to the elements its #[Each] names.
     *
     * @internal
     */
    public static function typed(mixed $value, ReflectionParameter|ReflectionProperty $member): mixed
    {
        $read = FromData::takes($member);

        if ($read !== null) {
            // the property names what reads it: the value is of the type that takes
            return self::typed($value, $read);
        }

        $type = $member->getType();
        $names = self::names($type);

        if (\is_string($value)) {
            return self::scalar($value, $names, $type === null || $type->allowsNull());
        }

        if (!\is_array($value)) {
            return $value;
        }

        foreach ($names as $name) {
            if (self::buildable($name)) {
                return self::fields($value, $name);
            }
        }

        foreach ($member->getAttributes(Each::class) as $attribute) {
            return self::elements($value, $attribute->newInstance()->rules);
        }

        return $value;
    }

    /**
     * The class the elements of a list are built of, as its #[Each] names it; null for elements of no class.
     *
     * @return null|class-string
     *
     * @internal
     */
    public static function elementClass(ReflectionParameter|ReflectionProperty $member): ?string
    {
        foreach ($member->getAttributes(Each::class) as $attribute) {
            foreach ($attribute->newInstance()->rules as $rule) {
                if (\is_string($rule) && self::buildable($rule) && !self::isValue($rule)) {
                    return $rule;
                }
            }
        }

        return null;
    }

    /**
     * The names of the types of a member, "null" aside; empty when it takes anything.
     *
     * @return list<string>
     *
     * @internal
     */
    public static function names(?ReflectionType $type): array
    {
        $members = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        $names = [];

        foreach ($members as $member) {
            if (!$member instanceof ReflectionNamedType || $member->getName() === 'mixed') {
                return [];
            }

            if ($member->getName() !== 'null') {
                $names[] = $member->getName();
            }
        }

        return $names;
    }

    /**
     * Whether a parameter of the request holds the class in one value: its method of #[FromData] reads it.
     *
     * @internal
     */
    public static function isValue(string $name): bool
    {
        $read = class_exists($name) ? FromData::takes($name) : null;

        return $read !== null && array_intersect(self::names($read->getType()), ['array', 'iterable']) === [];
    }

    /**
     * The types a string is made for a member of the type: of a class with a method of #[FromData], those it takes.
     *
     * @return non-empty-list<string>
     */
    private static function read(string $name): array
    {
        $names = class_exists($name) ? self::names(FromData::takes($name)?->getType()) : [];

        return $names === [] ? [$name] : $names;
    }

    /**
     * A class of yours that hydrate() builds from an array, not a date or an enum.
     *
     * @phpstan-assert-if-true class-string $name
     *
     * @internal
     */
    public static function buildable(string $name): bool
    {
        if (!class_exists($name)) {
            return false;
        }

        $reflection = new ReflectionClass($name);

        return !$reflection->isInternal() && $reflection->isInstantiable() && !is_a($name, DateTimeInterface::class, true);
    }

    /**
     * @param array<array-key, mixed> $data
     * @param class-string            $class
     *
     * @return array<array-key, mixed>
     */
    private static function fields(array $data, string $class): array
    {
        foreach (self::of($class) as [$key, $member]) {
            if (\array_key_exists($key, $data)) {
                $data[$key] = self::typed($data[$key], $member);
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
    private static function elements(array $elements, array $rules): array
    {
        $names = [];

        foreach ($rules as $rule) {
            if (\is_string($rule)) {
                $names[] = $rule;
            } elseif ($rule instanceof FromData) {
                array_push($names, ...self::names(FromData::takes($rule)->getType()));
            } elseif ($rule instanceof Type) {
                array_push($names, ...explode('|', $rule->type));
            }
        }

        $nullable = \in_array('null', $names, true);

        return array_map(static function (mixed $element) use ($names, $nullable): mixed {
            if (\is_string($element)) {
                return self::scalar($element, $names, $nullable);
            }

            foreach ($names as $name) {
                if (\is_array($element) && self::buildable($name)) {
                    return self::fields($element, $name);
                }
            }

            return $element;
        }, $elements);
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
