<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Psr;

use EugeneErg\AssertHttp\Decoders;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\ReadsRequests;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A request of PSR-7 a server got: a form as the server parsed it, with its files; any other body by its decoder.
 *
 * @implements ReadsRequests<ServerRequestInterface>
 */
final readonly class RequestReader implements ReadsRequests
{
    public function __construct(private Decoders $decoders = new Decoders()) {}

    /**
     * @param ServerRequestInterface $request
     */
    #[Override]
    public function read(object $request, array $path = []): Input
    {
        $type = $request->getHeaderLine('Content-Type');
        $files = $request->getUploadedFiles();
        $parsed = $request->getParsedBody();
        $content = Decoders::parsed($type) ? null : $this->decoders->read((string) $request->getBody(), $type);
        $body = $content === null ? array_replace_recursive(\is_array($parsed) ? $parsed : [], $files) : $content->data;
        $cookies = array_filter($request->getCookieParams(), \is_string(...));

        return new Input($path, $request->getUri()->getQuery(), $request->getHeaders(), $cookies, $body, $content === null || $content->textual, $files);
    }

    #[Override]
    public function consumes(): array
    {
        return $this->decoders->consumed();
    }
}
