<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures\Failures;

use EugeneErg\AssertHttp\Attributes\Status;
use EugeneErg\AssertHttp\Problems\FailureException;

#[Status(410)]
final class Gone extends FailureException {}
