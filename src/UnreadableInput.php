<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use RuntimeException;

/**
 * A body or a field not in the format it says: a bad request before any rule is checked.
 */
final class UnreadableInput extends RuntimeException {}
