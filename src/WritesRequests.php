<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use LogicException;

/**
 * An Output as a request to an API you call.
 *
 * @template R of object
 */
interface WritesRequests
{
    /**
     * @param string $template the URI with the segments of its path in braces: "https://api.test/orders/{id}"
     *
     * @return R
     *
     * @throws LogicException data the format cannot hold, a segment with no value
     */
    public function write(Output $output, string $method, string $template): object;
}
