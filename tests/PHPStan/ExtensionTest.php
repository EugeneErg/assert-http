<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests\PHPStan;

use EugeneErg\Assert\PHPStan\FieldsCollector;
use EugeneErg\Assert\PHPStan\ReadersCollector;
use EugeneErg\Assert\PHPStan\UnnamedElementsRule;
use Override;
use PHPStan\DependencyInjection\MissingServiceException;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * extension.neon tells the rule of Assert the attributes and the methods of this package.
 *
 * @internal
 *
 * @extends RuleTestCase<UnnamedElementsRule>
 */
#[CoversNothing]
final class ExtensionTest extends RuleTestCase
{
    public function testTheClassesOfRequestsAreRead(): void
    {
        // for the analyser to find the classes
        require_once __DIR__ . '/data/requests.php';

        $this->analyse([__DIR__ . '/data/requests.php'], [
            self::error(22, 'Marked'),
            self::error(29, 'Whole'),
            self::error(35, 'Located'),
            self::error(45, 'Written'),
            self::error(52, 'Pointing'),
            self::error(58, 'Hydrated'),
            self::error(64, 'Typed'),
        ]);
    }

    /**
     * @return array{string, int, string}
     */
    private static function error(int $line, string $class): array
    {
        return [
            "PHPDoc says the elements of Requests\\{$class}::\$lines are Requests\\Line, but #[Each] does not, and Assert reads only attributes.",
            $line,
            'Name the class for Assert: #[Each(\Requests\Line::class)]',
        ];
    }

    /**
     * @throws MissingServiceException
     */
    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(UnnamedElementsRule::class);
    }

    /**
     * @throws MissingServiceException
     */
    #[Override]
    protected function getCollectors(): array
    {
        return [
            self::getContainer()->getByType(FieldsCollector::class),
            self::getContainer()->getByType(ReadersCollector::class),
        ];
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../../extension.neon',
            __DIR__ . '/../../vendor/eugene-erg/assert/extension.neon',
        ];
    }
}
