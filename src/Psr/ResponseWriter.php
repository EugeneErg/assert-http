<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Psr;

use EugeneErg\AssertHttp\Encoder;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Output;
use EugeneErg\AssertHttp\WritesResponses;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * A response of PSR-7, made by the factories of PSR-17; the cookies set by Set-Cookie.
 *
 * @implements WritesResponses<ResponseInterface>
 */
final readonly class ResponseWriter implements WritesResponses
{
    public function __construct(
        private ResponseFactoryInterface $responses,
        private StreamFactoryInterface $streams,
        private Encoder $encoder = new Json(),
    ) {}

    #[Override]
    public function write(Output $output, int $status = 200): ResponseInterface
    {
        $response = $this->responses->createResponse($status);

        foreach ($output->responseHeaders($this->encoder) as $name => $values) {
            $response = $response->withHeader($name, $values);
        }

        $content = $output->content($this->encoder);

        return $content === null ? $response : $response->withBody($this->streams->createStream($content));
    }

    #[Override]
    public function produces(): string
    {
        return $this->encoder->type();
    }
}
