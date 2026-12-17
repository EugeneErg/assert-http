<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Problems;

/**
 * An error the client caused, which the adapters answer as a Problem: what an action throws and its @throws tells,
 * so the document says it. Its status is the #[Status] of its class: one class, one status. FailureException is
 * the one to extend; this is for an exception that extends another already.
 */
interface Failure
{
    /**
     * The Problem it is answered with, of the status of its class.
     */
    public function problem(): Problem;
}
