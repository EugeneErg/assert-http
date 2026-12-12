<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Style;

final class SpaceList
{
    /** @var null|list<string> */
    #[Query(style: Style::SpaceDelimited, explode: false)]
    public ?array $id = null;
}
