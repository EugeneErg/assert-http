<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\Type;

final readonly class Delivery
{
    /**
     * @param list<list<Pickup>> $routes
     * @param list<string>       $notes
     */
    public function __construct(
        public Courier|Pickup|null $by = null,
        #[Each(new Each(Pickup::class))]
        public array $routes = [],
        public Courier|Pickup|null $back = null,
        #[Each(new Type('string'))]
        public array $notes = [],
        public ?self $next = null,
    ) {}
}
