<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;
use EugeneErg\AssertHttp\Decoder;

/**
 * A field whose string is written in a format of its own: #[Decoded(Json::class)] reads the JSON in a field of a
 * form, as Telegram sends "media" beside the files.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Decoded
{
    /**
     * @param class-string<Decoder> $decoder a class that needs no arguments
     */
    public function __construct(public string $decoder) {}
}
