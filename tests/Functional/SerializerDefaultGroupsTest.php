<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional;

use Nelmio\ApiDocBundle\Tests\Functional\Entity\EntityWithDefaultGroups;
use OpenApi\Annotations as OA;
use OpenApi\Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

final class SerializerDefaultGroupsTest extends WebTestCase
{
    /**
     * @param string[]|null           $groups
     * @param array<string, mixed>    $serializationContext
     * @param array<string, mixed>    $defaultContext
     * @param array<string, string[]> $expected             property names indexed by schema name
     */
    #[DataProvider('provideContexts')]
    public function testPropertiesWithoutGroups(?array $groups, array $serializationContext, array $defaultContext, array $expected): void
    {
        if (!\defined(AbstractNormalizer::class.'::ENABLE_DEFAULT_GROUPS')) {
            self::markTestSkipped('The "enable_default_groups" option requires symfony/serializer 8.2 or higher.');
        }

        $factory = new ConfigurableContainerFactory();
        $factory->create([], null, [
            'framework' => ['serializer' => ['enabled' => true, 'default_context' => $defaultContext]],
            'nelmio_api_doc' => ['models' => ['names' => [[
                'alias' => 'Aliased',
                'type' => EntityWithDefaultGroups::class,
                'groups' => $groups,
                'serializationContext' => $serializationContext,
            ]]]],
        ], []);

        $api = $factory->getContainer()->get('nelmio_api_doc.generator.default')->generate();

        $actual = [];
        foreach ($api->components->schemas as $schema) {
            $actual[$schema->schema] = array_map(static fn (OA\Property $property): string => $property->property, Generator::UNDEFINED === $schema->properties ? [] : $schema->properties);
        }

        self::assertEquals($expected, $actual);
    }

    public static function provideContexts(): \Generator
    {
        $enabled = ['enable_default_groups' => true];
        $disabled = ['enable_default_groups' => false];
        $nested = ['EntityWithDefaultGroupsNested' => ['nestedUngrouped']];

        yield 'disabled by default' => [['Default', 'details'], [], [], ['Aliased' => ['default', 'details']]];
        yield 'enabled for the model' => [['Default', 'details'], $enabled, [], ['Aliased' => ['ungrouped', 'default', 'details', 'nested']] + $nested];
        yield 'enabled in the default context' => [['Default', 'details'], [], $enabled, ['Aliased' => ['ungrouped', 'default', 'details', 'nested']] + $nested];
        yield 'the model takes precedence over the default context' => [['Default', 'details'], $disabled, $enabled, ['Aliased' => ['default', 'details']]];
        yield 'short class name' => [['EntityWithDefaultGroups'], $enabled, [], ['Aliased' => ['ungrouped', 'default', 'nested'], 'EntityWithDefaultGroupsNested' => []]];
        yield 'custom groups only' => [['details'], $enabled, [], ['Aliased' => ['details']]];
        yield 'no groups' => [null, [], $enabled, ['Aliased' => ['ungrouped', 'default', 'details', 'other', 'nested'], 'EntityWithDefaultGroupsNested' => ['nestedUngrouped', 'nestedOther']]];
    }
}
