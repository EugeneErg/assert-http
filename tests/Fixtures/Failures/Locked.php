<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures\Failures;

use DomainException;
use EugeneErg\AssertHttp\Attributes\Status;
use EugeneErg\AssertHttp\Problems\Failure;
use EugeneErg\AssertHttp\Problems\Problem;
use Override;

#[Status(423)]
final class Locked extends DomainException implements Failure
{
    #[Override]
    public function problem(): Problem
    {
        return new Problem('Locked', 423, detail: 'The order is being paid.');
    }
}
