<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

/**
 * What a value points to elsewhere in the request.
 */
interface Resolver
{
    public function resolve(mixed $value, Input $input): mixed;
}
