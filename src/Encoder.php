<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use LogicException;

/**
 * A format data are written in: a body, or a field in a format of its own.
 */
interface Encoder
{
    /**
     * @throws LogicException data the format cannot hold, as a file in JSON
     */
    public function encode(mixed $data): string;

    /**
     * The Content-Type of what encode() writes: "application/json".
     */
    public function type(): string;
}
