<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use LogicException;

/**
 * Where in a request a field is, other than a key of the body, and how it is written there.
 */
abstract readonly class Location
{
    /** Whether a list or an object is written as one item per name (true) or in one value (false). */
    public bool $explode;

    /**
     * @param null|string $name    the name in the request; the key of the field when null
     * @param null|bool   $explode true by default for the form style, as in OpenAPI; false for a cookie, which
     *                             holds a list or an object in one value
     *
     * @throws LogicException a style this part of a request does not take
     */
    public function __construct(
        public ?string $name,
        public Style $style,
        ?bool $explode,
    ) {
        if (!\in_array($style, static::styles(), true)) {
            throw new LogicException(\sprintf(
                'The style %s is not one of %s: %s.',
                $style->value,
                $this->in(),
                implode(', ', array_map(static fn(Style $style): string => $style->value, static::styles())),
            ));
        }

        $this->explode = $explode ?? ($style === Style::Form && static::class !== Cookie::class);
    }

    /**
     * The part of the request, as violations name it: "path", "query", "header" or "cookie".
     */
    abstract public function in(): string;

    /**
     * The styles this part of a request takes, as OpenAPI allows them.
     *
     * @return non-empty-list<Style>
     */
    abstract protected static function styles(): array;
}
