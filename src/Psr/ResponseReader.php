<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Psr;

use EugeneErg\AssertHttp\Decoders;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\ReadsResponses;
use Override;
use Psr\Http\Message\ResponseInterface;

/**
 * A response of PSR-7 of an API you call: its headers and its body.
 *
 * @implements ReadsResponses<ResponseInterface>
 */
final readonly class ResponseReader implements ReadsResponses
{
    public function __construct(private Decoders $decoders = new Decoders()) {}

    /**
     * @param ResponseInterface $response
     */
    #[Override]
    public function read(object $response): Input
    {
        $content = $this->decoders->read((string) $response->getBody(), $response->getHeaderLine('Content-Type'));

        return new Input(headers: $response->getHeaders(), body: $content->data, textual: $content->textual);
    }
}
