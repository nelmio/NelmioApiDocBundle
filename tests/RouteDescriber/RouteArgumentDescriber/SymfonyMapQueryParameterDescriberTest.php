<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\RouteDescriber\RouteArgumentDescriber;

use Nelmio\ApiDocBundle\RouteDescriber\RouteArgumentDescriber\SymfonyMapQueryParameterDescriber;
use OpenApi\Spec as OA;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class SymfonyMapQueryParameterDescriberTest extends TestCase
{
    public function testTheFilterDescribesTheItemsOfAnArrayParameter(): void
    {
        $operation = new OA\Operation();

        (new SymfonyMapQueryParameterDescriber())->describe($this->arrayArgument(), $operation);

        $schema = $operation->parameters[0]->schema;
        self::assertSame('ids[]', $operation->parameters[0]->name);
        self::assertSame('array', $schema->type);
        self::assertInstanceOf(OA\Schema::class, $schema->items);
        self::assertSame('integer', $schema->items->type);
    }

    public function testTheFilterCompletesItemsAlreadyDescribedWithoutOverwritingThem(): void
    {
        $operation = new OA\Operation(parameters: [
            new OA\Parameter(name: 'ids[]', in: 'query', schema: new OA\Schema(type: 'array', items: new OA\Schema(description: 'Identifiers', minimum: 10))),
        ]);

        (new SymfonyMapQueryParameterDescriber())->describe($this->arrayArgument(['min_range' => 1]), $operation);

        $items = $operation->parameters[0]->schema->items;
        self::assertInstanceOf(OA\Schema::class, $items);
        self::assertSame('Identifiers', $items->description);
        self::assertSame('integer', $items->type);
        self::assertSame(10, $items->minimum);
    }

    public function testItemsReferencingAComponentAreLeftAsTheyAre(): void
    {
        $operation = new OA\Operation(parameters: [
            new OA\Parameter(name: 'ids[]', in: 'query', schema: new OA\Schema(type: 'array', items: new OA\Schema\Ref('#/components/schemas/Id'))),
        ]);

        (new SymfonyMapQueryParameterDescriber())->describe($this->arrayArgument(), $operation);

        $items = $operation->parameters[0]->schema->items;
        self::assertInstanceOf(OA\Schema\Ref::class, $items);
        self::assertNull($items->type);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function arrayArgument(array $options = []): ArgumentMetadata
    {
        return new ArgumentMetadata('ids', 'array', false, false, null, false, [
            new MapQueryParameter(filter: \FILTER_VALIDATE_INT, options: $options),
        ]);
    }
}
