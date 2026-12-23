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

use Nelmio\ApiDocBundle\ModelDescriber\Annotations\SymfonyConstraintAnnotationReader;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use Nelmio\ApiDocBundle\Tests\ModelDescriber\Annotations\Fixture as CustomAssert;
use OpenApi\Spec as OA;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

class SymfonyConstraintAnnotationReaderTest extends TestCase
{
    public function testUpdatePropertyFix1283(): void
    {
        $entity = new class {
            #[Assert\Length(min: 1)]
            #[Assert\NotBlank()]
            public $property1;

            #[Assert\NotBlank()]
            public $property2;
        };

        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');
        Util::getProperty($schema, 'property2');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);
        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property2'), $schema->properties[1]->schema);

        // expect required to be numeric array with sequential keys (not [0 => ..., 2 => ...])
        self::assertEquals($schema->required, ['property1', 'property2']);
    }

    #[DataProvider('provideOptionalProperty')]
    public function testOptionalProperty(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');
        Util::getProperty($schema, 'property2');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);
        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property2'), $schema->properties[1]->schema);

        // expect required to be numeric array with sequential keys (not [0 => ..., 2 => ...])
        self::assertEquals($schema->required, ['property2']);
    }

    public static function provideOptionalProperty(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\NotBlank(allowNull: true)]
            #[Assert\Length(min: 1)]
            public $property1;
            #[Assert\NotBlank]
            public $property2;
        }];
    }

    #[DataProvider('provideAssertChoiceResultsInNumericArray')]
    public function testAssertChoiceResultsInNumericArray(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        // expect enum to be numeric array with sequential keys (not [1 => "active", 2 => "active"])
        self::assertEquals($schema->properties[0]->schema->enum, ['active', 'blocked']);
    }

    public static function provideAssertChoiceResultsInNumericArray(): \Generator
    {
        \define('TEST_ASSERT_CHOICE_STATUSES', [
            1 => 'active',
            2 => 'blocked',
        ]);

        yield 'Attributes' => [new class {
            #[Assert\Length(min: 1)]
            #[Assert\Choice(choices: TEST_ASSERT_CHOICE_STATUSES)]
            public $property1;
        }];
    }

    #[DataProvider('provideMultipleChoiceConstraintsApplyEnumToItems')]
    public function testMultipleChoiceConstraintsApplyEnumToItems(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertInstanceOf(OA\Schema::class, $schema->properties[0]->schema->items);
        self::assertEquals($schema->properties[0]->schema->items->enum, ['one', 'two']);
    }

    public static function provideMultipleChoiceConstraintsApplyEnumToItems(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Choice(choices: ['one', 'two'], multiple: true)]
            public $property1;
        }];
    }

    #[DataProvider('provideChoiceConstraintsWithMatchFalseApplyNotEnum')]
    public function testChoiceConstraintsWithMatchFalseApplyNotEnum(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertNull($schema->properties[0]->schema->enum);
        self::assertInstanceOf(OA\Schema::class, $schema->properties[0]->schema->not);
        self::assertEquals($schema->properties[0]->schema->not->enum, ['one', 'two']);
    }

    public static function provideChoiceConstraintsWithMatchFalseApplyNotEnum(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Choice(choices: ['one', 'two'], match: false)]
            public $property1;
        }];
    }

    #[DataProvider('provideMultipleChoiceConstraintsWithMatchFalseApplyNotEnumToItems')]
    public function testMultipleChoiceConstraintsWithMatchFalseApplyNotEnumToItems(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertSame('array', $schema->properties[0]->schema->type);
        self::assertInstanceOf(OA\Schema::class, $schema->properties[0]->schema->items);
        self::assertNull($schema->properties[0]->schema->items->enum);
        self::assertInstanceOf(OA\Schema::class, $schema->properties[0]->schema->items->not);
        self::assertEquals($schema->properties[0]->schema->items->not->enum, ['one', 'two']);
    }

    public static function provideMultipleChoiceConstraintsWithMatchFalseApplyNotEnumToItems(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Choice(choices: ['one', 'two'], multiple: true, match: false)]
            public $property1;
        }];
    }

    #[DataProvider('provideLengthConstraintDoesNotSetMaxLengthIfMaxIsNotSet')]
    public function testLengthConstraintDoesNotSetMaxLengthIfMaxIsNotSet(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertNull($schema->properties[0]->schema->maxLength);
        self::assertSame(1, $schema->properties[0]->schema->minLength);
    }

    public static function provideLengthConstraintDoesNotSetMaxLengthIfMaxIsNotSet(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Length(min: 1)]
            public $property1;
        }];
    }

    #[DataProvider('provideLengthConstraintDoesNotSetMinLengthIfMinIsNotSet')]
    public function testLengthConstraintDoesNotSetMinLengthIfMinIsNotSet(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertNull($schema->properties[0]->schema->minLength);
        self::assertSame(100, $schema->properties[0]->schema->maxLength);
    }

    public static function provideLengthConstraintDoesNotSetMinLengthIfMinIsNotSet(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Length(max: 100)]
            public $property1;
        }];
    }

    public function testCompoundValidationRules(): void
    {
        $entity = new class {
            #[CustomAssert\CompoundValidationRule()]
            public $property1;
        };
        $propertyName = 'property1';

        $schema = new OA\Schema();
        Util::getProperty($schema, $propertyName);

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, $propertyName), $schema->properties[0]->schema);

        self::assertSame([$propertyName], $schema->required);
        self::assertSame(0, $schema->properties[0]->schema->minimum);
        self::assertTrue($schema->properties[0]->schema->exclusiveMinimum);
        self::assertSame(5, $schema->properties[0]->schema->maximum);
        self::assertTrue($schema->properties[0]->schema->exclusiveMaximum);
    }

    #[DataProvider('provideCountConstraintDoesNotSetMinItemsIfMinIsNotSet')]
    public function testCountConstraintDoesNotSetMinItemsIfMinIsNotSet(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertNull($schema->properties[0]->schema->minItems);
        self::assertSame(10, $schema->properties[0]->schema->maxItems);
    }

    public static function provideCountConstraintDoesNotSetMinItemsIfMinIsNotSet(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Count(max: 10)]
            public $property1;
        }];
    }

    #[DataProvider('provideCountConstraintDoesNotSetMaxItemsIfMaxIsNotSet')]
    public function testCountConstraintDoesNotSetMaxItemsIfMaxIsNotSet(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertNull($schema->properties[0]->schema->maxItems);
        self::assertSame(10, $schema->properties[0]->schema->minItems);
    }

    public static function provideCountConstraintDoesNotSetMaxItemsIfMaxIsNotSet(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Count(min: 10)]
            public $property1;
        }];
    }

    #[DataProvider('provideCountConstraintSetsMinMaxPropertiesForObjectType')]
    public function testCountConstraintSetsMinMaxPropertiesForObjectType(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');
        $schema->properties[0]->schema->type = 'object';

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertSame(1, $schema->properties[0]->schema->minProperties);
        self::assertSame(10, $schema->properties[0]->schema->maxProperties);
        self::assertNull($schema->properties[0]->schema->minItems);
        self::assertNull($schema->properties[0]->schema->maxItems);
    }

    public static function provideCountConstraintSetsMinMaxPropertiesForObjectType(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Count(min: 1, max: 10)]
            public $property1;
        }];
    }

    #[DataProvider('provideRangeConstraintDoesNotSetMaximumIfMaxIsNotSet')]
    public function testRangeConstraintDoesNotSetMaximumIfMaxIsNotSet(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertNull($schema->properties[0]->schema->maximum);
        self::assertSame(10, $schema->properties[0]->schema->minimum);
    }

    public static function provideRangeConstraintDoesNotSetMaximumIfMaxIsNotSet(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Range(min: 10)]
            public $property1;
        }];
    }

    #[DataProvider('provideRangeConstraintDoesNotSetMinimumIfMinIsNotSet')]
    public function testRangeConstraintDoesNotSetMinimumIfMinIsNotSet(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertNull($schema->properties[0]->schema->minimum);
        self::assertSame(10, $schema->properties[0]->schema->maximum);
    }

    public static function provideRangeConstraintDoesNotSetMinimumIfMinIsNotSet(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\Range(max: 10)]
            public $property1;
        }];
    }

    /**
     * re-using another provider here, since all constraints land in the default
     * group when `group={"someGroup"}` is not set.
     */
    #[DataProvider('provideRangeConstraintDoesNotSetMinimumIfMinIsNotSet')]
    public function testReaderWithValidationGroupsEnabledChecksForDefaultGroupWhenNoSerializationGroupsArePassed(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');
        $reader = new SymfonyConstraintAnnotationReader(true);
        $reader->setSchema($schema);

        // no serialization groups passed here
        $reader->updateProperty(
            new \ReflectionProperty($entity, 'property1'),
            $schema->properties[0]->schema
        );

        self::assertSame(10, $schema->properties[0]->schema->maximum, 'should have read constraints in the default group');
    }

    #[DataProvider('provideConstraintsWithGroups')]
    public function testReaderWithValidationGroupsEnabledDoesNotReadAnnotationsWithoutDefaultGroupIfNoGroupsArePassed(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');
        $reader = new SymfonyConstraintAnnotationReader(true);
        $reader->setSchema($schema);

        // no serialization groups passed here
        $reader->updateProperty(
            new \ReflectionProperty($entity, 'property1'),
            $schema->properties[0]->schema
        );

        self::assertSame(['property1'], $schema->required, 'should have read constraint in default group');
        self::assertNull($schema->properties[0]->schema->minimum, 'should not have read constraint in other group');
    }

    #[DataProvider('provideConstraintsWithGroups')]
    public function testReaderWithValidationGroupsEnabledReadsOnlyConstraintsWithGroupsProvided(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');
        $reader = new SymfonyConstraintAnnotationReader(true);
        $reader->setSchema($schema);

        // no serialization groups passed here
        $reader->updateProperty(
            new \ReflectionProperty($entity, 'property1'),
            $schema->properties[0]->schema,
            ['other']
        );

        self::assertNull($schema->required, 'should not have read constraint in default group');
        self::assertSame(1, $schema->properties[0]->schema->minimum, 'should have read constraint in other group');
    }

    #[DataProvider('provideConstraintsWithGroups')]
    public function testReaderWithValidationGroupsEnabledCanReadFromMultipleValidationGroups(object $entity): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');
        $reader = new SymfonyConstraintAnnotationReader(true);
        $reader->setSchema($schema);

        // no serialization groups passed here
        $reader->updateProperty(
            new \ReflectionProperty($entity, 'property1'),
            $schema->properties[0]->schema,
            ['other', Constraint::DEFAULT_GROUP]
        );

        self::assertSame(['property1'], $schema->required, 'should have read constraint in default group');
        self::assertSame(1, $schema->properties[0]->schema->minimum, 'should have read constraint in other group');
    }

    public static function provideConstraintsWithGroups(): \Generator
    {
        yield 'Attributes' => [new class {
            #[Assert\NotBlank()]
            #[Assert\Range(min: 1, groups: ['other'])]
            public $property1;
        }];
    }

    public function testChoiceConstraintsWithStaticCallback(): void
    {
        if (\PHP_VERSION_ID < 80500) {
            self::markTestSkipped('This tests requires PHP >= 8.5.0');
        }

        $entity = new ChoiceConstraintsWithPHP85StaticCallbackEntity();

        $schema = new OA\Schema();
        Util::getProperty($schema, 'property1');

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(new \ReflectionProperty($entity, 'property1'), $schema->properties[0]->schema);

        self::assertEquals($schema->properties[0]->schema->enum, ['test1', 'test2']);
    }

    /**
     * @param string[]|null $expectedEnum
     */
    #[DataProvider('provideChoiceCallbacksOnAbstractClass')]
    public function testChoiceCallbacksOnAbstractClass(string $propertyName, ?array $expectedEnum): void
    {
        $schema = new OA\Schema();
        Util::getProperty($schema, $propertyName);

        $symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader();
        $symfonyConstraintAnnotationReader->setSchema($schema);

        $symfonyConstraintAnnotationReader->updateProperty(
            new \ReflectionProperty(AbstractChoiceCallbackEntity::class, $propertyName),
            $schema->properties[0]->schema
        );

        if (null === $expectedEnum) {
            self::assertNull($schema->properties[0]->schema->enum);
        } else {
            self::assertSame($expectedEnum, $schema->properties[0]->schema->enum);
        }
    }

    public static function provideChoiceCallbacksOnAbstractClass(): \Generator
    {
        yield 'static method' => ['staticCallback', ['test1', 'test2']];
        yield 'abstract static method' => ['abstractCallback', null];
        yield 'non-static method' => ['nonStaticCallback', null];
    }
}
