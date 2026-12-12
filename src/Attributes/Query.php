<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use Override;

/**
 * A parameter of the query string: ?page=2 with #[Query] on $page. Styles: form (by default), spaceDelimited, pipeDelimited, deepObject.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Query extends Location
{
    public function __construct(?string $name = null, Style $style = Style::Form, ?bool $explode = null)
    {
        parent::__construct($name, $style, $explode);
    }

    #[Override]
    public function in(): string
    {
        return 'query';
    }
}
