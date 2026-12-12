<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

/**
 * How a parameter writes a list or an object, as OpenAPI names it. For [3, 4, 5] in "id":
 * simple "3,4,5", label ".3,4,5", matrix ";id=3,4,5", form "id=3,4,5" (exploded "id=3&id=4&id=5"),
 * spaceDelimited "id=3%204%205", pipeDelimited "id=3|4|5"; for an object, deepObject "id[role]=admin". Each part
 * of a request takes its own: a path simple, label or matrix; a query form, spaceDelimited, pipeDelimited or
 * deepObject; a header simple; a cookie form or cookie.
 */
enum Style: string
{
    case Simple = 'simple';
    case Label = 'label';
    case Matrix = 'matrix';
    case Form = 'form';
    case SpaceDelimited = 'spaceDelimited';
    case PipeDelimited = 'pipeDelimited';
    case DeepObject = 'deepObject';

    /**
     * A cookie as the Cookie header writes it (OpenAPI 3.2): "id=3,4,5", not percent-encoded. A cookie of the form
     * style is read and written the same way, which for a plain value is what form means too.
     */
    case Cookie = 'cookie';
}
