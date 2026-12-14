<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use LogicException;
use Override;

/**
 * A segment of the path: /orders/{id} with #[Path] on $id. Styles: simple (by default), label, matrix.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Path extends Location
{
    /**
     * @throws LogicException a style this part of a request does not take
     */
    public function __construct(?string $name = null, Style $style = Style::Simple, ?bool $explode = null)
    {
        parent::__construct($name, $style, $explode);
    }

    #[Override]
    public function in(): string
    {
        return 'path';
    }

    #[Override]
    protected static function styles(): array
    {
        return [Style::Simple, Style::Label, Style::Matrix];
    }
}
