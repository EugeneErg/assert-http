<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

/**
 * A response of an API you call, as an Input, whatever its status.
 *
 * @template R of object
 */
interface ReadsResponses
{
    /**
     * @param R $response
     *
     * @throws UnreadableInput a body not in the format of its Content-Type
     */
    public function read(object $response): Input;
}
