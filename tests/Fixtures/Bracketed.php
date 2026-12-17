<?php

declare(strict_types=1);

namespace Elsewhere {
}

namespace EugeneErg\AssertHttp\Tests\Fixtures {
    use EugeneErg\AssertHttp\Tests\Fixtures\Failures\Gone;

    abstract class Bracketed
    {
        /**
         * @throws Gone
         * @throws Failures\OrderNotFound
         * @throws \EugeneErg\AssertHttp\Tests\Fixtures\Failures\Locked
         */
        abstract public function show(): void;
    }
}
