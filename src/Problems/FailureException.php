<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Problems;

use EugeneErg\AssertHttp\Failures;
use Exception;
use LogicException;
use Override;
use Throwable;

/**
 * A Failure in one line: its message is the detail of its Problem, its title the reason phrase of its status.
 *
 *     #[Status(404)]
 *     final class OrderNotFound extends FailureException {}
 *
 *     throw new OrderNotFound('Order 7 is not found.');
 */
abstract class FailureException extends Exception implements Failure
{
    public function __construct(string $detail = '', ?Throwable $previous = null)
    {
        parent::__construct($detail, 0, $previous);
    }

    /**
     * @throws LogicException a class without #[Status]
     */
    #[Override]
    final public function problem(): Problem
    {
        $status = Failures::status(static::class);

        return new Problem(Failures::title($status), $status, detail: $this->getMessage() === '' ? null : $this->getMessage());
    }
}
