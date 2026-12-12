<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

/**
 * A format of a body or of a field: its text as data.
 */
interface Decoder
{
    /**
     * @throws UnreadableInput the text is not of the format
     */
    public function decode(string $text): mixed;

    /**
     * Whether the data are strings that stand for other types, as in a form: "5" is read as an int where the field
     * is one. JSON tells its types itself.
     */
    public function textual(): bool;
}
