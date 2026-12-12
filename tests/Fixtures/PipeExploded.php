<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Style;

/**
 * A style that cannot write its field.
 */
final class PipeExploded
{
    /** @var null|list<string> */
    #[Query(style: Style::PipeDelimited, explode: true)]
    public ?array $id = null;
}
