<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use LogicException;
use Override;

/**
 * A cookie: #[Cookie('session')]. A list or an object is written in one value: "3,4,5".
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Cookie extends Location
{
    /**
     * @throws LogicException a style this part of a request does not take
     */
    public function __construct(?string $name = null, Style $style = Style::Form, ?bool $explode = null)
    {
        parent::__construct($name, $style, $explode);
    }

    #[Override]
    public function in(): string
    {
        return 'cookie';
    }

    #[Override]
    protected static function styles(): array
    {
        return [Style::Form, Style::Cookie];
    }
}
