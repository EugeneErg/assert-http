<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Violation;
use RuntimeException;

/**
 * An exception of yours, given the violations.
 */
final class Refused extends RuntimeException
{
    /**
     * @param non-empty-list<Violation> $violations
     */
    public function __construct(public readonly array $violations)
    {
        parent::__construct('refused');
    }
}
