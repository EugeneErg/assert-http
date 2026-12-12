<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use EugeneErg\AssertHttp\Resolver;

/**
 * A field whose values point elsewhere in the request: #[Resolved(Attachments::class)] puts the file "photo" where
 * the field says "attach://photo".
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Resolved
{
    /**
     * @param class-string<Resolver> $resolver a class that needs no arguments
     */
    public function __construct(public string $resolver) {}
}
