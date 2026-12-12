<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\Fixtures;

use DateTimeImmutable;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertHttp\Attributes\Cookie;
use EugeneErg\AssertHttp\Attributes\Header;
use EugeneErg\AssertHttp\Attributes\Path;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Style;

/**
 * Every type a string of a query becomes.
 */
final class Search
{
    public static int $count = 0;

    #[Query]
    public ?int $int = null;

    #[Query]
    public ?float $float = null;

    #[Query]
    public ?bool $bool = null;

    #[Query]
    public ?true $yes = null;

    #[Query]
    public ?false $no = null;

    #[Query]
    public int|string|null $either = null;

    #[Query]
    public int|float|null $number = null;

    #[Query]
    public ?Kind $kind = null;

    #[Query]
    public ?Color $color = null;

    #[Query]
    public ?Nothing $nothing = null;

    #[Query]
    public ?DateTimeImmutable $since = null;

    #[Query]
    public mixed $anything = null;

    /** A field with no type takes the string. */
    #[Query]
    public $untyped; // @phpstan-ignore missingType.property

    /** @var null|list<int> */
    #[Query(explode: false)]
    #[A\Each(new A\Type('int|null'))]
    public ?array $ids = null;

    /** @var null|list<Range> */
    #[Query]
    #[A\Each(Range::class)]
    public ?array $ranges = null;

    /** @var null|list<string> */
    #[Query]
    public ?array $plain = null;

    #[Query(style: Style::DeepObject)]
    public ?Range $range = null;

    #[Query]
    #[A\From('q')]
    public ?string $text = null;

    #[Header]
    #[A\From(7)]
    public ?string $seven = null;

    #[Query]
    #[A\From(8)]
    public ?int $eight = null;

    #[Query(explode: false)]
    public ?Range $box = null;

    /** @var null|list<string> */
    #[Header('X-Tags')]
    public ?array $tags = null;

    /** @var null|list<string> */
    #[Cookie]
    public ?array $flags = null;

    /** @var null|list<string> */
    #[Path(style: Style::Label)]
    public ?array $parts = null;

    /** @var null|array<string, string> */
    #[Query(style: Style::DeepObject)]
    public ?array $filter = null;
}
