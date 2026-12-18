<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\Assert\Violation;
use EugeneErg\AssertHttp\Places;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Places::class)]
final class PlacesTest extends TestCase
{
    public function testANameOfYoursStays(): void
    {
        $violation = new Violation('lessThan', ['page'], 'my page must be less than limit', template: '{subject} must be less than {limit}', arguments: ['subject' => 'my page', 'limit' => 'page'], paths: ['limit' => ['page']]);
        [$located] = Places::locate([$violation], ['page' => ['query', 'page']]);

        self::assertSame(['subject' => 'my page', 'limit' => 'query.page'], $located->arguments);
        self::assertSame('my page must be less than query.page', $located->message);
        self::assertSame(['query', 'page'], $located->path);
        self::assertSame(['limit' => ['query', 'page']], $located->paths);
    }

    public function testElsewhere(): void
    {
        $violation = new Violation('x', ['other'], 'other is bad', template: '{subject} is bad', arguments: ['subject' => 'other']);

        self::assertSame([$violation->message, ['other']], [Places::locate([$violation], ['page' => ['query', 'page']])[0]->message, Places::locate([$violation], ['page' => ['query', 'page']])[0]->path]);
    }
}
