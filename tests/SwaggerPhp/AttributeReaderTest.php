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

    public function testMethodAttributesDoNotHaveToFormAnOperation(): void
    {
        // the swagger-php assembler rejects a parameter attribute next to a lone response attribute
        $attributes = (new AttributeReader())->readMethod(new \ReflectionMethod(SpecAttributes::class, 'show'));

        self::assertCount(2, $attributes);
        self::assertInstanceOf(OA\Response::class, $attributes[0]);
        self::assertInstanceOf(OA\Parameter::class, $attributes[1]);
        $reflector = $attributes[1]->getReflector();
        self::assertInstanceOf(\ReflectionParameter::class, $reflector);
        self::assertSame('id', $reflector->getName());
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

        (new AttributeReader())->readMethod(new \ReflectionMethod(ClassicAttributes::class, 'parameter'));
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
