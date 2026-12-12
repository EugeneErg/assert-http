<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Style;

final class CookieList
{
    /** @var null|list<string> */
    #[Cookie(style: Style::Cookie)]
    public ?array $flags = null;
}
