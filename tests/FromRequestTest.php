<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\AssertHttp\Attributes\FromRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversClass(FromRequest::class)]
final class FromRequestTest extends TestCase
{
    public function testAMarkOfAClass(): void
    {
        $attributes = (new ReflectionClass(Fixtures\Marked::class))->getAttributes(FromRequest::class);

        self::assertSame([FromRequest::class], array_map(static fn($attribute): string => $attribute->newInstance()::class, $attributes));
    }
}
