<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Psr;

use EugeneErg\AssertHttp\Encoder;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Output;
use EugeneErg\AssertHttp\WritesRequests;
use Override;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * A request of PSR-7 to an API you call, made by the factories of PSR-17; the body in the format of the encoder.
 *
 * @implements WritesRequests<RequestInterface>
 */
final readonly class RequestWriter implements WritesRequests
{
    public function __construct(
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private Encoder $encoder = new Json(),
    ) {}

    #[Override]
    public function write(Output $output, string $method, string $template): RequestInterface
    {
        $request = $this->requests->createRequest($method, $output->uri($template));

        foreach ($output->requestHeaders($this->encoder) as $name => $values) {
            $request = $request->withHeader($name, $values);
        }

        $content = $output->content($this->encoder);

        return $content === null ? $request : $request->withBody($this->streams->createStream($content));
    }
}
