<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use Override;

/**
 * A header, by its name in any case: #[Header('X-Request-Id')]. The style is simple: "3,4,5".
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Header extends Location
{
    public function __construct(?string $name = null, Style $style = Style::Simple, ?bool $explode = null)
    {
        parent::__construct($name, $style, $explode);
    }

    #[Override]
    public function in(): string
    {
        return 'header';
    }
}
