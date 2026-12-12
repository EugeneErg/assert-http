<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

/**
 * Where in a request a field is, other than a key of the body, and how it is written there.
 */
abstract readonly class Location
{
    /** Whether a list or an object is written as one item per name (true) or in one value (false). */
    public bool $explode;

    /**
     * @param null|string $name    the name in the request; the key of the field when null
     * @param null|bool   $explode true by default for the form style, as in OpenAPI
     */
    public function __construct(
        public ?string $name,
        public Style $style,
        ?bool $explode,
    ) {
        $this->explode = $explode ?? $style === Style::Form;
    }

    /**
     * The part of the request, as violations name it: "path", "query", "header" or "cookie".
     */
    abstract public function in(): string;
}
