<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests;

use Nelmio\ApiDocBundle\OpenApiBuilder;
use OpenApi\Augmenter\Docblocks;
use OpenApi\Augmenter\Types;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use OpenApi\Utils\PipeInterface;
use PHPUnit\Framework\TestCase;

class OpenApiBuilderTest extends TestCase
{
    public function testAnUnsupportedVersionIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('OpenAPI version "2.0" is not supported.');

        (new OpenApiBuilder())->build(DescribesSpecification::from($this->specification()), '2.0');
    }

    public function testAnAddedAugmenterRuns(): void
    {
        $builder = new OpenApiBuilder();
        $builder->addAugmenter(new RenameInfoAugmenter());

        self::assertSame('Renamed', $builder->build(DescribesSpecification::from($this->specification()))['info']['title']);
    }

    public function testARemovedAugmenterDoesNotRun(): void
    {
        self::assertSame('A model declared by a user.', $this->declaredSchema(new OpenApiBuilder())['description'] ?? null);

        $builder = new OpenApiBuilder();
        $builder->removeAugmenter(Docblocks::class);

        self::assertArrayNotHasKey('description', $this->declaredSchema($builder));
    }

    public function testTheTypeOfSchemasIsInferred(): void
    {
        $specification = $this->specification();
        // a schema with properties and no type is an object, whether a user declared it or the bundle generated it
        $declared = new OA\Schema(component: 'Declared', properties: [new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer'))]);
        $declared->setReflector(new \ReflectionClass(DeclaredModel::class));
        $generated = new OA\Schema(component: 'Generated', properties: [new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer'))]);
        $specification->schemas = [$declared, $generated];

        $schemas = (new OpenApiBuilder())->build(DescribesSpecification::from($specification))['components']['schemas'];

        self::assertSame('object', ((array) $schemas['Declared'])['type'] ?? null);
        self::assertSame('object', ((array) $schemas['Generated'])['type'] ?? null);
    }

    public function testAnAugmenterCanBeAddedBeforeTypes(): void
    {
        $builder = new OpenApiBuilder();
        $builder->addAugmenter(new DescribeTypeAugmenter(), Types::class);

        self::assertSame('untyped', $this->inferredSchema($builder)['description'] ?? null);
        self::assertSame('object', $this->inferredSchema($builder)['type'] ?? null);
    }

    public function testTypesCanBeRemoved(): void
    {
        $builder = new OpenApiBuilder();
        $builder->removeAugmenter(Types::class);

        self::assertArrayNotHasKey('type', $this->inferredSchema($builder));
    }

    public function testEmptyPathsAreWritten(): void
    {
        $document = (new OpenApiBuilder())->build(DescribesSpecification::from($this->specification()));

        self::assertEquals(new \stdClass(), $document['paths']);
        self::assertSame(['openapi', 'info', 'paths'], array_keys($document));
    }

    /**
     * @return array<string, mixed>
     */
    private function inferredSchema(OpenApiBuilder $builder): array
    {
        $specification = $this->specification();
        $declared = new OA\Schema(component: 'Declared', properties: [new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer'))]);
        $declared->setReflector(new \ReflectionClass(DeclaredModel::class));
        $specification->schemas = [$declared];

        return (array) $builder->build(DescribesSpecification::from($specification))['components']['schemas']['Declared'];
    }

    /**
     * @return array<string, mixed>
     */
    private function declaredSchema(OpenApiBuilder $builder): array
    {
        $specification = $this->specification();
        $declared = new OA\Schema(component: 'Declared');
        $declared->setReflector(new \ReflectionClass(DeclaredModel::class));
        $specification->schemas = [$declared];

        return (array) $builder->build(DescribesSpecification::from($specification))['components']['schemas']['Declared'];
    }

    private function specification(): Specification
    {
        $specification = new Specification();
        $specification->info = new OA\Info(title: 'Test', version: '1.0.0');

        return $specification;
    }
}

/**
 * @implements PipeInterface<Specification>
 */
final class DescribeTypeAugmenter implements PipeInterface
{
    public function __invoke(mixed $payload): mixed
    {
        // added before the types are inferred: the schema has no type yet
        foreach ($payload->schemas as $schema) {
            $schema->description = null === $schema->type ? 'untyped' : 'typed';
        }

        return null;
    }

    public function group(): string|\BackedEnum
    {
        return (new Types())->group();
    }
}

final class RenameInfoAugmenter
{
    public function __invoke(Specification $specification): void
    {
        $specification->info->title = 'Renamed';
    }
}

/**
 * A model declared by a user.
 */
final class DeclaredModel
{
}
