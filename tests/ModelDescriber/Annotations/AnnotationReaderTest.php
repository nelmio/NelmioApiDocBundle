<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\ModelDescriber\Annotations;

use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Model\ModelRegistry;
use Nelmio\ApiDocBundle\ModelDescriber\Annotations\OpenApiAnnotationsReader;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use OpenApi\Undefined;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AnnotationReaderTest extends TestCase
{
    #[DataProvider('provideProperty')]
    public function testProperty(object $entity): void
    {
        $schema = new OA\Schema();
        $property1 = Util::getPropertySchema($schema, 'property1');
        $property2 = Util::getPropertySchema($schema, 'property2');

        $registry = new ModelRegistry([], new Specification(), []);
        $openApiAnnotationsReader = new OpenApiAnnotationsReader(
            $registry,
            ['json']
        );
        $openApiAnnotationsReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $property1);
        $openApiAnnotationsReader->updateProperty(new \ReflectionProperty($entity, 'property2'), $property2);

        self::assertEquals(1, $property1->example);
        self::assertSame(Undefined::UNDEFINED, $property1->description);

        self::assertEquals('some example', $property2->example);
        self::assertEquals('some description', $property2->description);
    }

    public static function provideProperty(): \Generator
    {
        yield 'Property with a schema' => [new class {
            #[OA\Property(schema: new OA\Schema(example: 1))]
            public $property1;
            #[OA\Property(schema: new OA\Schema(example: 'some example', description: 'some description'))]
            public $property2;
        }];

        yield 'Property with a sibling schema' => [new class {
            #[OA\Property]
            #[OA\Schema(example: 1)]
            public $property1;
            #[OA\Property]
            #[OA\Schema(example: 'some example', description: 'some description')]
            public $property2;
        }];

        yield 'Bare schema' => [new class {
            #[OA\Schema(example: 1)]
            public $property1;
            #[OA\Schema(example: 'some example', description: 'some description')]
            public $property2;
        }];
    }

    public function testPropertyName(): void
    {
        $entity = new class {
            #[OA\Property(property: 'renamed')]
            public $property1;
            #[OA\Schema(type: 'string')]
            public $property2;

            #[OA\Property(property: 'fromMethod')]
            public function getProperty3(#[OA\Property(property: 'fromParameter')] mixed $value = null): string
            {
                return '';
            }
        };

        $reader = new OpenApiAnnotationsReader(new ModelRegistry([], new Specification(), []), ['json']);

        self::assertSame('renamed', $reader->getPropertyName(new \ReflectionProperty($entity, 'property1'), 'default'));
        self::assertSame('default', $reader->getPropertyName(new \ReflectionProperty($entity, 'property2'), 'default'));
        self::assertSame('fromMethod', $reader->getPropertyName(new \ReflectionMethod($entity, 'getProperty3'), 'default'));
    }

    public function testPropertyRequiredFlag(): void
    {
        $entity = new class {
            #[OA\Property(required: true)]
            public $property1;
            #[OA\Property(required: false)]
            public $property2;
        };

        $schema = new OA\Schema(required: ['property2']);
        $property1 = Util::getPropertySchema($schema, 'property1');
        $property2 = Util::getPropertySchema($schema, 'property2');

        $reader = new OpenApiAnnotationsReader(new ModelRegistry([], new Specification(), []), ['json']);
        $reader->updateSchema(new \ReflectionClass($entity), $schema);
        $reader->updateProperty(new \ReflectionProperty($entity, 'property1'), $property1);
        $reader->updateProperty(new \ReflectionProperty($entity, 'property2'), $property2);

        self::assertSame(['property1'], $schema->required);
        self::assertTrue(Util::getProperty($schema, 'property1')->required);
        self::assertFalse(Util::getProperty($schema, 'property2')->required);
    }

    public function testItemsShortcut(): void
    {
        $entity = new class {
            #[OA\Schema\Items(type: 'string', description: 'The names')]
            public $property1;
        };

        $schema = new OA\Schema();
        $property1 = Util::getPropertySchema($schema, 'property1');

        $reader = new OpenApiAnnotationsReader(new ModelRegistry([], new Specification(), []), ['json']);
        $reader->updateProperty(new \ReflectionProperty($entity, 'property1'), $property1);

        self::assertSame('array', $property1->type);
        self::assertSame('The names', $property1->description);
        self::assertInstanceOf(OA\Schema::class, $property1->items);
        self::assertSame('string', $property1->items->type);
        self::assertSame(Undefined::UNDEFINED, $property1->items->description);
    }

    public function testPropertyModelIsRegistered(): void
    {
        $entity = new class {
            #[OA\Property(schema: new Model(type: \DateTimeImmutable::class))]
            public $property1;
        };

        $schema = new OA\Schema();
        $property1 = Util::getPropertySchema($schema, 'property1');

        $reader = new OpenApiAnnotationsReader(new ModelRegistry([], new Specification(), []), ['json']);
        $reader->updateProperty(new \ReflectionProperty($entity, 'property1'), $property1);

        self::assertSame('#/components/schemas/DateTimeImmutable', $property1->ref);
    }

    public function testSchemaExamples(): void
    {
        $schema = new OA\Schema(component: 'Colors');

        $registry = new ModelRegistry([], new Specification(), []);
        $openApiAnnotationsReader = new OpenApiAnnotationsReader($registry, ['json']);
        $openApiAnnotationsReader->updateSchema(new \ReflectionClass(new #[OA\Schema(component: 'Ignored', examples: ['red', 'blue'])] class {}), $schema);

        self::assertSame(['red', 'blue'], $schema->examples);
        self::assertSame('Colors', $schema->component);
    }
}
