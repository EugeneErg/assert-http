<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

enum Kind: int
{
    // one case: the type of its value tells the type of the enum
    case Retail = 1;
}
