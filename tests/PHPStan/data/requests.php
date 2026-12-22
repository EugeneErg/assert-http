<?php

declare(strict_types=1);

namespace Requests;

use EugeneErg\AssertHttp\Attributes\Body;
use EugeneErg\AssertHttp\Attributes\Decoded;
use EugeneErg\AssertHttp\Attributes\FromRequest;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Attributes\Resolved;
use EugeneErg\AssertHttp\Formats\Json;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Resolvers\Attachments;

final class Line {}

#[FromRequest]
final class Marked
{
    /** @var list<Line> */
    public array $lines = [];
}

final class Whole
{
    /** @var list<Line> */
    #[Body]
    public array $lines = [];
}

final class Located
{
    /** @var list<Line> */
    public array $lines = [];

    #[Query]
    public int $page = 1;
}

final class Written
{
    /** @var list<Line> */
    #[Decoded(Json::class)]
    public array $lines = [];
}

final class Pointing
{
    /** @var list<Line> */
    #[Resolved(Attachments::class)]
    public array $lines = [];
}

final class Hydrated
{
    /** @var list<Line> */
    public array $lines = [];
}

final class Typed
{
    /** @var list<Line> */
    public array $lines = [];
}

final class Free
{
    /** @var list<Line> */
    public array $lines = [];
}

function read(Input $input): void
{
    $input->hydrate(Hydrated::class);
    $input->data(Typed::class);
    new Free();
}
