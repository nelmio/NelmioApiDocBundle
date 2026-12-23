<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\SwaggerPhp;

use Nelmio\ApiDocBundle\OpenApiPhp\AttributeReader;
use OpenApi\Attributes as Classic;
use OpenApi\Spec as OA;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AttributeReaderTest extends TestCase
{
    public function testSpecAttributesAreRead(): void
    {
        $attributes = (new AttributeReader())->read(new \ReflectionProperty(SpecAttributes::class, 'name'));

        self::assertCount(1, $attributes);
        self::assertInstanceOf(OA\Property::class, $attributes[0]);
    }

    public function testRouteMethodAttributesNestIntoTheOperationOfTheRoute(): void
    {
        // the method declares no operation: the route's is added, and the method and parameter attributes nest into it
        $attributes = (new AttributeReader())->readRouteMethod(new \ReflectionMethod(SpecAttributes::class, 'show'), '/items/{id}', ['get']);

        self::assertCount(1, $attributes);
        $operation = $attributes[0];
        self::assertInstanceOf(OA\Operation::class, $operation);
        self::assertSame('/items/{id}', $operation->path);
        self::assertSame('get', $operation->method);
        self::assertCount(1, $operation->responses ?? []);
        self::assertCount(1, $operation->parameters ?? []);
        $reflector = $operation->parameters[0]->getReflector();
        self::assertInstanceOf(\ReflectionParameter::class, $reflector);
        self::assertSame('id', $reflector->getName());
    }

    public function testRouteMethodAttributesAreSplitPerHttpMethod(): void
    {
        $attributes = (new AttributeReader())->readRouteMethod(new \ReflectionMethod(SpecAttributes::class, 'show'), '/items/{id}', ['get', 'post']);

        self::assertSame(['get', 'post'], array_map(static fn (object $operation): ?string => $operation instanceof OA\Operation ? $operation->method : null, $attributes));
        foreach ($attributes as $operation) {
            self::assertInstanceOf(OA\Operation::class, $operation);
            self::assertCount(1, $operation->responses ?? []);
            self::assertCount(1, $operation->parameters ?? []);
        }
    }

    public function testAnOperationOfAnotherPathIsDropped(): void
    {
        $attributes = (new AttributeReader())->readRouteMethod(new \ReflectionMethod(SpecAttributes::class, 'other'), '/items', ['get']);

        self::assertCount(1, $attributes);
        self::assertInstanceOf(OA\Operation::class, $attributes[0]);
        self::assertSame('/items', $attributes[0]->path);
        self::assertNotSame('Another route', $attributes[0]->summary);
    }

    public static function provideClassicAttributes(): \Generator
    {
        yield 'class' => [new \ReflectionClass(ClassicAttributes::class), '"'.ClassicAttributes::class.'"'];
        yield 'property' => [new \ReflectionProperty(ClassicAttributes::class, 'name'), '"'.ClassicAttributes::class.'::name"'];
        yield 'class constant' => [new \ReflectionClassConstant(ClassicAttributes::class, 'KIND'), '"'.ClassicAttributes::class.'::KIND"'];
        yield 'parameter' => [new \ReflectionParameter([ClassicAttributes::class, 'parameter'], 'id'), 'the parameter "$id" of "'.ClassicAttributes::class.'::parameter()"'];
    }

    #[DataProvider('provideClassicAttributes')]
    public function testClassicAttributesFailWithTheMigrationMessage(\ReflectionClass|\ReflectionProperty|\ReflectionClassConstant|\ReflectionParameter $reflector, string $where): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('is used on '.$where.'; it is not supported anymore.');

        (new AttributeReader())->read($reflector);
    }

    public function testClassicAttributesOfAMethodFailWithTheMigrationMessage(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The swagger-php classic attribute "'.Classic\Get::class.'" is used on "'.ClassicAttributes::class.'::method()"');

        (new AttributeReader())->readMethod(new \ReflectionMethod(ClassicAttributes::class, 'method'));
    }

    public function testClassicAttributesOfAMethodParameterFailWithTheMigrationMessage(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('is used on the parameter "$id" of "'.ClassicAttributes::class.'::parameter()"');

        (new AttributeReader())->readRouteMethod(new \ReflectionMethod(ClassicAttributes::class, 'parameter'), '/', ['get']);
    }
}

class SpecAttributes
{
    #[OA\Property]
    public string $name = '';

    #[OA\Response(response: 200, description: 'The item')]
    public function show(#[OA\Parameter\Path] int $id): void
    {
    }

    #[OA\Operation\Get(path: '/elsewhere', summary: 'Another route')]
    public function other(): void
    {
    }
}

#[Classic\Schema]
class ClassicAttributes
{
    #[Classic\Property]
    public const KIND = 'kind';

    #[Classic\Property]
    public string $name = '';

    #[Classic\Get]
    public function method(): void
    {
    }

    public function parameter(#[Classic\Parameter] int $id): void
    {
    }
}
