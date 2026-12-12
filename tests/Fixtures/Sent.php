<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use SplFileInfo;

/**
 * A file sent with a name of its own beside its path, as an uploaded file of a framework.
 */
final class Sent extends SplFileInfo
{
    public function __construct(string $path, public readonly string $original)
    {
        parent::__construct($path);
    }
}
