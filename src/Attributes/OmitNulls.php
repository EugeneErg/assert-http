<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;

/**
 * A class whose null fields are left out of the body Output writes, not written as null: RFC 9457 means "no
 * value" by a member that is not there, and `"instance": null` is not a URI.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class OmitNulls {}
