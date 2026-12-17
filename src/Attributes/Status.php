<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use LogicException;

/**
 * The status an answer is written with: on an action whose return type is the class of its body (a class of data
 * shared, as #[Status(201)] public function store(...): OrderView), on a class that is only an answer
 * (#[Status(202)] final class Queued), on a Failure (#[Status(404)] final class OrderNotFound). The class wins over
 * the action. The document reads it without running anything, so it is never an argument of an object.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION)]
final readonly class Status
{
    /**
     * @throws LogicException a status no response has
     */
    public function __construct(
        public int $code,
    ) {
        if ($code < 100 || $code > 599) {
            throw new LogicException(\sprintf('%d is not a status of a response.', $code));
        }
    }
}
