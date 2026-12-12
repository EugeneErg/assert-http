<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\AssertHttp\Decoders\Form;
use EugeneErg\AssertHttp\Decoders\Json;

/**
 * The decoders of bodies by media type: JSON (and every "+json") and forms; add your own with with().
 */
final readonly class Decoders
{
    /** @var array<string, Decoder> */
    private array $decoders;

    /**
     * @param array<string, Decoder> $decoders by media type, in small letters: "application/xml"
     */
    public function __construct(array $decoders = [])
    {
        $this->decoders = $decoders + ['application/json' => new Json(), 'application/x-www-form-urlencoded' => new Form()];
    }

    public function with(string $type, Decoder $decoder): self
    {
        return new self([strtolower($type) => $decoder] + $this->decoders);
    }

    /**
     * The decoder of a Content-Type ("application/problem+json; charset=utf-8"); null when none reads it.
     */
    public function of(string $contentType): ?Decoder
    {
        $type = strtolower(trim(explode(';', $contentType)[0]));

        return $this->decoders[$type] ?? (str_ends_with($type, '+json') ? $this->decoders['application/json'] : null);
    }
}
