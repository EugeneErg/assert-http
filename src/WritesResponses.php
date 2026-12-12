<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use LogicException;

/**
 * An Output as the response of a server.
 *
 * @template R of object
 */
interface WritesResponses
{
    /**
     * @return R
     *
     * @throws LogicException data the format cannot hold
     */
    public function write(Output $output, int $status = 200): object;
}
