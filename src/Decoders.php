<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp;

use EugeneErg\AssertHttp\Formats\Form;
use EugeneErg\AssertHttp\Formats\Json;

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
     * The media types a body is decoded from: what an operation of the document consumes.
     *
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys($this->decoders);
    }

    /**
     * The decoder of a Content-Type ("application/problem+json; charset=utf-8"); null when none reads it.
     */
    public function of(string $contentType): ?Decoder
    {
        $type = strtolower(trim(explode(';', $contentType)[0]));

        return $this->decoders[$type] ?? (str_ends_with($type, '+json') ? $this->decoders['application/json'] : null);
    }

    /**
     * The media types a reader reads a body in: those of the decoders, and the forms a server parses.
     *
     * @return list<string>
     */
    public function consumed(): array
    {
        return array_values(array_unique([...$this->types(), 'application/x-www-form-urlencoded', 'multipart/form-data']));
    }

    /**
     * A body by its Content-Type: decoded, the text itself when no decoder reads it, nothing when empty.
     *
     * @throws UnreadableInput a body not in its format
     */
    public function read(string $content, string $contentType): Content
    {
        if ($content === '') {
            return new Content(null, false);
        }

        $decoder = $this->of($contentType);

        // a body no decoder reads, text/plain: the text itself
        return $decoder === null ? new Content($content, true) : new Content($decoder->decode($content), $decoder->textual());
    }

    /**
     * Whether a body of the Content-Type is a form a server parses itself, with its files:
     * application/x-www-form-urlencoded or multipart/form-data.
     */
    public static function parsed(string $contentType): bool
    {
        $type = strtolower($contentType);

        return str_starts_with($type, 'application/x-www-form-urlencoded') || str_starts_with($type, 'multipart/form-data');
    }
}
