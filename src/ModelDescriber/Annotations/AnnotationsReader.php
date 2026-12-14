<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\ModelDescriber\Annotations;

use Nelmio\ApiDocBundle\Attribute\Ignore;
use Nelmio\ApiDocBundle\Model\ModelRegistry;
use OpenApi\Spec as OA;

/**
 * @internal
 */
class AnnotationsReader
{
    private PropertyPhpDocReader $phpDocReader;
    private OpenApiAnnotationsReader $openApiAnnotationsReader;
    private SymfonyConstraintAnnotationReader $symfonyConstraintAnnotationReader;
    private ReflectionReader $reflectionReader;

    /**
     * @param string[] $mediaTypes
     */
    public function __construct(
        ModelRegistry $modelRegistry,
        array $mediaTypes,
        bool $useValidationGroups = false,
    ) {
        $this->phpDocReader = new PropertyPhpDocReader();
        $this->openApiAnnotationsReader = new OpenApiAnnotationsReader($modelRegistry, $mediaTypes);
        $this->symfonyConstraintAnnotationReader = new SymfonyConstraintAnnotationReader($useValidationGroups);
        $this->reflectionReader = new ReflectionReader();
    }

    public function updateDefinition(\ReflectionClass $reflectionClass, OA\Schema $schema): bool
    {
        $this->openApiAnnotationsReader->updateSchema($reflectionClass, $schema);
        $this->symfonyConstraintAnnotationReader->setSchema($schema);
        $this->reflectionReader->setSchema($schema);

        return $this->shouldDescribeModelProperties($schema);
    }

    /**
     * @param \ReflectionProperty|\ReflectionMethod $reflection
     */
    public function getPropertyName($reflection, string $default): string
    {
        return $this->openApiAnnotationsReader->getPropertyName($reflection, $default);
    }

    /**
     * Updates the schema of a property of the model (as returned by {@see \Nelmio\ApiDocBundle\OpenApiPhp\Util::getPropertySchema()}).
     *
     * @param \ReflectionProperty|\ReflectionMethod $reflection
     * @param string[]|null                         $serializationGroups
     */
    public function updateProperty($reflection, OA\Schema $property, ?array $serializationGroups = null): void
    {
        $this->openApiAnnotationsReader->updateProperty($reflection, $property, $serializationGroups);
        $this->phpDocReader->updateProperty($reflection, $property);
        $this->reflectionReader->updateProperty($reflection, $property);
        $this->symfonyConstraintAnnotationReader->updateProperty($reflection, $property, $serializationGroups);
    }

    /**
     * @param \ReflectionProperty[]|\ReflectionMethod[] $reflections
     */
    public function shouldDescribeProperty(array $reflections): bool
    {
        foreach ($reflections as $reflection) {
            if ([] !== $reflection->getAttributes(Ignore::class)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the model describer should continue reading class properties
     * after updating the open api schema from an `OA\Schema` definition.
     *
     * Users may manually define a `type` or `ref` on a schema, and if that's the case
     * model describers should _probably_ not describe any additional properties or try
     * to merge in properties.
     */
    private function shouldDescribeModelProperties(OA\Schema $schema): bool
    {
        return (null === $schema->type || 'object' === $schema->type)
            && null === $schema->ref;
    }
}
