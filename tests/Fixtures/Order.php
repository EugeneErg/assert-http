<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Query;

final readonly class Order
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        #[Path]
        #[A\Positive]
        public int $id,
        #[Header('X-Request-Id')]
        #[A\Uuid]
        public string $requestId,
        public string $note,
        #[A\Positive]
        public int $qty = 1,
        #[Query]
        #[A\Positive]
        public int $page = 1,
        #[Query]
        #[A\Each(new A\Type('string'), new A\Length(max: 3))]
        public array $tags = [],
        #[Cookie]
        public ?string $session = null,
    ) {}
}
