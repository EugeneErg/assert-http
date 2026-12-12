<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Style;

/**
 * A style that cannot write its field.
 */
final class SpaceScalar
{
    #[Query(style: Style::SpaceDelimited, explode: false)]
    public ?int $id = null;
}
