<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;

/**
 * The whole body in one field: a list, a string of text/plain, an object of a class of its own. A field with no
 * attribute is a key of the body.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Body {}
