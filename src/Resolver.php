<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

/**
 * What a value points to elsewhere in a request, both ways.
 */
interface Resolver
{
    /**
     * The value with what it points to in its place.
     */
    public function resolve(mixed $value, Input $input): mixed;

    /**
     * The value with references in place of what goes elsewhere, and what goes there by name: the parts of a form.
     *
     * @param string $name the key of the field, to name the parts after
     *
     * @return array{mixed, array<string, mixed>}
     */
    public function refer(mixed $value, string $name): array;
}
