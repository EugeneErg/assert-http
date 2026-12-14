<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Cookie;

/**
 * An exploded cookie of a list, which no runtime writes.
 */
final class CookieExploded
{
    /** @var null|list<string> */
    #[Cookie(explode: true)]
    public ?array $flags = null;
}
