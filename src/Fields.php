<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use DateTimeInterface;
use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\From;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\Attributes\Keys;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;

/**
 * The fields of a class as Assert::hydrate() reads them. of() and names() are for others to read the fields as Input
 * does: the bridge to OpenAPI and the packages for frameworks. The rest is the package's own.
 */
final class Fields
{
    /**
     * The fields of the class by name: the parameters of its constructor (the property of the name when
     * promoted, or with no attributes of its own), then its other public properties.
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
            $property = $properties[$parameter->getName()] ?? null;
            // as Assert reads them: a parameter that is not promoted tells of itself, when it tells anything
            $members[$parameter->getName()] = $property === null || (!$parameter->isPromoted() && $parameter->getAttributes() !== []) ? $parameter : $property;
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
     * @param null|string $self the class "self" is, of the member
     *
     * @return list<string>
     */
    public static function names(?ReflectionType $type, ?string $self = null): array
    {
        $members = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        $names = [];

        foreach ($members as $member) {
            if (!$member instanceof ReflectionNamedType || $member->getName() === 'mixed') {
                return [];
            }

            if ($member->getName() !== 'null') {
                $names[] = $member->getName() === 'self' ? $self ?? 'self' : $member->getName();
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
}
