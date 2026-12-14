<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\ModelDescriber;

use Nelmio\ApiDocBundle\Model\Model;
use Nelmio\ApiDocBundle\Model\ModelRegistry;
use Nelmio\ApiDocBundle\ModelDescriber\FormModelDescriber;
use OpenApi\Spec\Property;
use OpenApi\Spec\Schema;
use OpenApi\Specification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormConfigInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\TypeInfo\Type;

class FormModelDescriberTest extends TestCase
{
    #[DataProvider('provideCsrfProtectionOptions')]
    public function testDescribeCreatesTokenPropertyDependingOnOptions(bool $csrfProtectionEnabled, string $tokenName, bool $expectProperty): void
    {
        $formConfigMock = $this->createMock(FormConfigInterface::class);
        $formConfigMock->expects(self::exactly($csrfProtectionEnabled ? 2 : 1))
            ->method('getOption')
            ->willReturnCallback(static function (string $option, $default) use ($csrfProtectionEnabled, $tokenName) {
                if ('csrf_protection' === $option) {
                    return $csrfProtectionEnabled;
                }

                if ('csrf_field_name' === $option) {
                    return $tokenName;
                }

                return $default;
            });

        $formMock = $this->createMock(FormInterface::class);
        $formMock->expects(self::exactly($csrfProtectionEnabled ? 2 : 1))
            ->method('getConfig')
            ->willReturn($formConfigMock);

        $formFactoryMock = $this->createMock(FormFactoryInterface::class);
        $formFactoryMock->expects(self::once())
            ->method('create')
            ->willReturn($formMock);

        $api = new Specification();
        $model = new Model(Type::object(FormType::class));
        $schema = new Schema();
        $modelRegistry = new ModelRegistry([], $api);

        $describer = new FormModelDescriber($formFactoryMock, [], false, true);
        $describer->setModelRegistry($modelRegistry);

        $describer->describe($model, $schema);

        if ($expectProperty) {
            $filteredProperties = array_filter($schema->properties, static function (Property $property) use ($tokenName) {
                return $property->property === $tokenName;
            });

            self::assertCount(1, $filteredProperties);
        } else {
            self::assertNull($schema->properties);
        }
    }

    public static function provideCsrfProtectionOptions(): \Generator
    {
        yield [true, '_token', true];
        yield [true, '_another_token', true];
        yield [false, '_token', false];
    }
}
