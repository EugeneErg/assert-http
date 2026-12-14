<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\AssertHttp\Problems\Problem;
use RuntimeException;

/**
 * An exception of an adapter, given the Problem to answer with.
 */
final class Answered extends RuntimeException
{
    public function __construct(public readonly Problem $problem)
    {
        parent::__construct($problem->title);
    }
}
