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
 *
 * On a method of a controller, or on a closure a route calls:
 *
 *     Route::get('/orders/{id}', #[Responds(OrderView::class)] fn(ShowOrder $query) => new Reply(...))->name('orders.show');
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION | Attribute::IS_REPEATABLE)]
final readonly class Responds
{
    public int $status;

    /**
     * @param null|class-string $class
     * @param null|int          $status 200 for a class, and to be given for a response without a body
     *
     * @throws LogicException a status no response has, a class there is not, neither a class nor a status
     */
    public function __construct(
        public ?string $class = null,
        ?int $status = null,
    ) {
        if ($class === null && $status === null) {
            throw new LogicException('A response names the class of its body, or its status: #[Responds(status: 204)].');
        }

        $status ??= 200;

        if ($status < 100 || $status > 599) {
            throw new LogicException(\sprintf('%d is not a status of a response.', $status));
        }

        if ($class !== null && !class_exists($class)) {
            throw new LogicException(\sprintf('There is no class %s to respond with.', $class));
        }

        $this->status = $status;
    }
}
