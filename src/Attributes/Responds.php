<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use LogicException;

/**
 * A response a controller chooses to give, for the document and for the check of what it returns: the class of
 * the body and the status, or no class for a response without a body. The responses to a request that breaks the
 * rules or cannot be read, or is not let in, are not declared: the adapters add them.
 *
 *     #[Responds(OrderView::class, 201)]
 *     #[Responds(status: 404)]
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Responds
{
    /**
     * @param null|class-string $class
     *
     * @throws LogicException a status no response has, a class there is not
     */
    public function __construct(
        public ?string $class = null,
        public int $status = 200,
    ) {
        if ($status < 100 || $status > 599) {
            throw new LogicException(\sprintf('%d is not a status of a response.', $status));
        }

        if ($class !== null && !class_exists($class)) {
            throw new LogicException(\sprintf('There is no class %s to respond with.', $class));
        }
    }
}
