<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use Override;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * A response of Symfony HttpClient, as an API answered.
 */
final readonly class ClientResponse implements ResponseInterface
{
    /**
     * @param array<string, list<string>> $headers
     */
    public function __construct(private int $status, private array $headers, private string $content) {}

    #[Override]
    public function getStatusCode(): int
    {
        return $this->status;
    }

    #[Override]
    public function getHeaders(bool $throw = true): array
    {
        $this->check($throw);

        return $this->headers;
    }

    #[Override]
    public function getContent(bool $throw = true): string
    {
        $this->check($throw);

        return $this->content;
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(bool $throw = true): array
    {
        return [];
    }

    #[Override]
    public function cancel(): void {}

    /**
     * As the client does: a status of an error throws, unless told not to.
     *
     * @throws Failed
     */
    private function check(bool $throw): void
    {
        if ($throw && $this->status >= 400) {
            throw new Failed($this);
        }
    }

    #[Override]
    public function getInfo(?string $type = null): mixed
    {
        return null;
    }
}
