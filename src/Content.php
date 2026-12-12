<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

/**
 * A body read: its data, and whether they are strings that stand for other types, as a form's are.
 */
final readonly class Content
{
    public function __construct(
        public mixed $data,
        public bool $textual,
    ) {}
}
