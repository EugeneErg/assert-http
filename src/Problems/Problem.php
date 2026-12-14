<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Problems;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\OmitNulls;

/**
 * The body of an answer to a request that could not be done, as RFC 9457 has it (application/problem+json); the
 * adapters of the frameworks write it for a request that breaks the rules (422) or cannot be read (400). The errors
 * are there only where there are violations of fields.
 */
#[OmitNulls]
final readonly class Problem
{
    /**
     * @param null|list<Error> $errors
     */
    public function __construct(
        public string $title,
        #[A\Between(100, 599)]
        public int $status,
        public string $type = 'about:blank',
        public ?string $detail = null,
        public ?string $instance = null,
        #[A\Each(Error::class)]
        public ?array $errors = null,
    ) {}

    /**
     * A request that breaks the rules: 422, with its violations.
     *
     * @param non-empty-list<Error> $errors
     */
    public static function invalid(array $errors): self
    {
        return new self('Unprocessable Content', 422, detail: 'The request breaks the rules of its fields.', errors: $errors);
    }

    /**
     * A request that cannot be read: 400, with why.
     */
    public static function unreadable(string $detail): self
    {
        return new self('Bad Request', 400, detail: $detail);
    }
}
