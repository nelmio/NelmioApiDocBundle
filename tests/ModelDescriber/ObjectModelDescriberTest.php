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
use Nelmio\ApiDocBundle\ModelDescriber\ObjectModelDescriber;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use Nelmio\ApiDocBundle\TypeDescriber\TypeDescriberInterface;
use OpenApi\Annotations as OA;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PropertyInfo\PropertyInfoExtractorInterface;
use Symfony\Component\TypeInfo\Type;

final class ObjectModelDescriberTest extends TestCase
{
    /**
     * @param array<string, mixed> $serializationContext
     */
    #[DataProvider('provideEnableDefaultGroups')]
    public function testEnableDefaultGroupsIsPassedToPropertyInfo(array $serializationContext, bool $enabledByDefault, bool $expected): void
    {
        $propertyInfo = $this->createMock(PropertyInfoExtractorInterface::class);
        $propertyInfo->expects(self::once())
            ->method('getProperties')
            ->with(\stdClass::class, ['serializer_groups' => ['Default'], 'enable_default_groups' => $expected])
            ->willReturn(null);

        $describer = new ObjectModelDescriber($propertyInfo, self::createStub(TypeDescriberInterface::class), [], enableDefaultGroups: $enabledByDefault);
        $describer->setModelRegistry(new ModelRegistry([], new OA\OpenApi(['_context' => Util::createContext(['version' => '3.0.0'])])));

        $describer->describe(new Model(Type::object(\stdClass::class), ['Default'], [], $serializationContext), new OA\Schema([]));
    }

    public static function provideEnableDefaultGroups(): \Generator
    {
        yield 'disabled by default' => [[], false, false];
        yield 'enabled by default' => [[], true, true];
        yield 'enabled for the model' => [['enable_default_groups' => true], false, true];
        yield 'disabled for the model' => [['enable_default_groups' => false], true, false];
    }
}
