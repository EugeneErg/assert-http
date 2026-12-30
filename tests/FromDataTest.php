<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Tests;

use EugeneErg\Assert\Attributes\Each;
use EugeneErg\Assert\Attributes\FromData;
use EugeneErg\Assert\ValidationException;
use EugeneErg\AssertHttp\Attributes\Query;
use EugeneErg\AssertHttp\Fields;
use EugeneErg\AssertHttp\Typing;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\Parameters;
use EugeneErg\AssertHttp\Tests\Fixtures\Figure;
use EugeneErg\AssertHttp\Tests\Fixtures\Price;
use EugeneErg\AssertHttp\Tests\Fixtures\Range;
use EugeneErg\AssertHttp\Tests\Fixtures\Weight;
use EugeneErg\AssertHttp\UnreadableInput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

/**
 * Classes read from one value: the text of a request becomes the type their method takes.
 *
 * @internal
 */
#[CoversClass(Fields::class)]
#[CoversClass(Typing::class)]
#[CoversClass(Parameters::class)]
#[UsesNamespace('EugeneErg\AssertHttp')]
final class FromDataTest extends TestCase
{
    /**
     * @throws UnreadableInput
     * @throws ValidationException
     */
    public function testAParameterOfARequest(): void
    {
        $search = new class (Price::parse('1')) {
            /**
             * @param list<Price>  $prices
             * @param list<Weight> $weights
             * @param list<Weight> $more
             */
            public function __construct(
                #[Query]
                public Price $price,
                #[Query]
                public ?Weight $weight = null,
                #[FromData(Weight::class, 'ofGrams')]
                #[Query]
                public ?Weight $other = null,
                #[Each(Price::class)]
                #[Query]
                public array $prices = [],
                #[Each(Weight::class)]
                #[Query]
                public array $weights = [],
                #[Each(new FromData(Weight::class, 'ofGrams'))]
                #[Query]
                public array $more = [],
            ) {}
        };

        $input = new Input(query: 'price=5+EUR&weight=1500&other=2500&prices=1&prices=2&weights=1&weights=2&more=3');

        self::assertSame(
            ['price' => '5 EUR', 'weight' => 1500, 'other' => 2500, 'prices' => ['1', '2'], 'weights' => [1, 2], 'more' => [3]],
            $input->data($search::class),
        );
        self::assertEquals(new Weight(1, 500), $input->hydrate($search::class)->weight);

        $this->expectExceptionMessage('query.weight must be of type int, string given');
        (new Input(query: 'price=5&weight=heavy'))->hydrate($search::class);
    }

    /**
     * The method a property names wins over what its class is read by, or is not.
     *
     * @throws UnreadableInput
     */
    public function testAPropertyThatNamesTheMethod(): void
    {
        $search = new class (Price::of(1), new Range(1, 2)) {
            public function __construct(
                #[FromData(Price::class, 'of')]
                #[Query]
                public Price $price,
                #[FromData(self::class, 'range')]
                #[Query]
                public Range $range,
            ) {}

            public static function range(string $text): Range
            {
                return new Range((int) $text, 10);
            }
        };

        self::assertSame(['price' => 5, 'range' => '3'], (new Input(query: 'price=5&range=3'))->data($search::class));
    }

    /**
     * @throws UnreadableInput
     */
    public function testTheAttributesOfAPropertyThatIsNotPromoted(): void
    {
        $search = new class (1) {
            #[Query('page-number')]
            public int $page;

            public function __construct(int $page)
            {
                $this->page = $page;
            }
        };

        self::assertSame(['page' => 5], (new Input(query: 'page-number=5'))->data($search::class));
    }

    /**
     * In a body its fields may come too, each of its type.
     *
     * @throws UnreadableInput
     */
    public function testAFormWithTheFieldsOfTheClass(): void
    {
        $form = new class (new Weight(1), []) {
            /** @param list<Weight> $list */
            public function __construct(public Weight $weight, #[Each(Weight::class)] public array $list) {}
        };

        self::assertSame(
            ['weight' => ['kilograms' => 1, 'grams' => 5], 'list' => [7, ['kilograms' => 2]]],
            (new Input(body: ['weight' => ['kilograms' => '1', 'grams' => '5'], 'list' => ['7', ['kilograms' => '2']]], textual: true))->data($form::class),
        );
        self::assertSame(['weight' => 5], (new Input(body: ['weight' => '5'], textual: true))->data($form::class));
    }

    /**
     * A method that takes an array leaves the class what it was: an object of its fields.
     *
     * @throws UnreadableInput
     */
    public function testAMethodThatTakesAnArray(): void
    {
        $search = new class (new Figure(1)) {
            public function __construct(#[Query] public Figure $figure) {}
        };

        self::assertSame(['figure' => ['sides' => 5]], (new Input(query: 'sides=5'))->data($search::class));
        self::assertFalse(Fields::isValue(Figure::class));
        self::assertFalse(Fields::isValue('int'));
        self::assertTrue(Fields::isValue(Price::class));
    }
}
