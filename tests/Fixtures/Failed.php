<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use Override;
use RuntimeException;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class Failed extends RuntimeException implements ClientExceptionInterface
{
    public function __construct(private readonly ResponseInterface $response)
    {
        parent::__construct('failed');
    }

    #[Override]
    public function getResponse(): ResponseInterface
    {
        return $this->response;
    }
}
