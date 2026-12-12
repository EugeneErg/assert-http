<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use Override;

/**
 * A segment of the path: /orders/{id} with #[Path] on $id. Styles: simple (by default), label, matrix.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Path extends Location
{
    public function __construct(?string $name = null, Style $style = Style::Simple, ?bool $explode = null)
    {
        parent::__construct($name, $style, $explode);
    }

    #[Override]
    public function in(): string
    {
        return 'path';
    }
}
