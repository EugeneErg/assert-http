<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

/**
 * A request a server got, as an Input: Psr\RequestReader for PSR-7, the adapters of the frameworks for theirs.
 *
 * @template R of object
 */
interface ReadsRequests
{
    /**
     * @param R                        $request
     * @param array<array-key, string> $path    the segments of the path by the names of the route, as the router found them
     *
     * @throws UnreadableInput a body not in the format of its Content-Type
     */
    public function read(object $request, array $path = []): Input;

    /**
     * The media types a body is read in, for the document: those of the decoders and the forms a server parses.
     *
     * @return list<string>
     */
    public function consumes(): array;
}
