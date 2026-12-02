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

use Nelmio\ApiDocBundle\Model\ModelRegistry;
use Nelmio\ApiDocBundle\OpenApiPhp\AttributeReader;
use Nelmio\ApiDocBundle\OpenApiPhp\ModelRegister;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Contracts\AttributeInterface;
use OpenApi\Spec as OA;

/**
 * Reads the swagger-php attributes of a model (class, properties and methods) into its schema.
 *
 * @internal
 */
class OpenApiAnnotationsReader
{
    /**
     * The fields of a class-level `#[OA\Schema]` owned by the bundle (the name of the component).
     */
    private const IGNORED_SCHEMA_FIELDS = ['component', 'schema'];

    /**
     * The fields an `OA\Schema\Items` shortcut keeps on the array schema it stands for, the others describe the items.
     */
    private const ITEMS_ARRAY_FIELDS = ['title', 'description', 'deprecated', 'readOnly', 'writeOnly', 'xml', 'externalDocs', 'x'];

    private ModelRegister $modelRegister;

    private AttributeReader $attributeReader;

    /**
     * The schema of the model being described, which holds the properties.
     */
    private ?OA\Schema $schema = null;

    /**
     * @param string[] $mediaTypes
     */
    public function __construct(ModelRegistry $modelRegistry, array $mediaTypes)
    {
        $this->modelRegister = new ModelRegister($modelRegistry, $mediaTypes);
        $this->attributeReader = new AttributeReader();
    }

    public function updateSchema(\ReflectionClass $reflectionClass, OA\Schema $schema): void
    {
        $this->schema = $schema;

        if (null === $oaSchema = $this->getClassSchema($reflectionClass)) {
            return;
        }

        // Read #[Model] attributes
        ($this->modelRegister)($oaSchema);

        foreach (self::IGNORED_SCHEMA_FIELDS as $field) {
            $oaSchema->{$field} = null;
        }

        Util::mergeAttribute($schema, self::expandItemsShortcut($oaSchema));
    }

    /**
     * @param \ReflectionProperty|\ReflectionMethod $reflection
     */
    public function getPropertyName($reflection, string $default): string
    {
        return $this->getProperty($reflection)->property ?? $default;
    }

    /**
     * Merges the `#[OA\Property]` of a class property or a method (with its `#[OA\Schema]`) into the schema of the model property.
     *
     * @param \ReflectionProperty|\ReflectionMethod $reflection
     * @param string[]|null                         $serializationGroups
     */
    public function updateProperty($reflection, OA\Schema $property, ?array $serializationGroups = null): void
    {
        if (null === $oaProperty = $this->getProperty($reflection)) {
            return;
        }

        // Read #[Model] attributes
        ($this->modelRegister)($oaProperty, $serializationGroups);

        if (null !== $oaProperty->required) {
            $this->setRequired($property, $oaProperty->required);
        }

        if ($oaProperty->schema instanceof OA\Schema) {
            Util::mergeAttribute($property, self::expandItemsShortcut($oaProperty->schema));
        }
    }

    /**
     * Applies the `required` flag of a `#[OA\Property]` to the model property and to the required list of the model.
     */
    private function setRequired(OA\Schema $property, bool $required): void
    {
        if (null === $this->schema || null === $name = Util::getSchemaPropertyName($this->schema, $property)) {
            return;
        }

        Util::getProperty($this->schema, $name)->required = $required;

        if ($required) {
            $this->schema->required = array_values(array_unique([...$this->schema->required ?? [], $name]));
        } elseif (null !== $this->schema->required) {
            $this->schema->required = array_values(array_diff($this->schema->required, [$name]));
        }
    }

    /**
     * An `OA\Schema\Items` used as a schema stands for an array of such items.
     */
    private static function expandItemsShortcut(OA\Schema $schema): OA\Schema
    {
        if (!$schema instanceof OA\Schema\Items) {
            return $schema;
        }

        $items = new OA\Schema();
        Util::mergeAttribute($items, $schema);

        $array = new OA\Schema(type: 'array', items: $items);
        $unset = new OA\Schema();
        foreach (self::ITEMS_ARRAY_FIELDS as $field) {
            $array->{$field} = $items->{$field};
            $items->{$field} = $unset->{$field};
        }

        return $array;
    }

    private function getClassSchema(\ReflectionClass $reflectionClass): ?OA\Schema
    {
        foreach ($this->attributeReader->read($reflectionClass) as $attribute) {
            if ($attribute instanceof OA\Schema) {
                return $attribute;
            }
        }

        return null;
    }

    /**
     * The first `#[OA\Property]` of a class property or a method; a bare `#[OA\Schema]` stands for one too.
     *
     * @param \ReflectionProperty|\ReflectionMethod $reflection
     */
    private function getProperty($reflection): ?OA\Property
    {
        if ($reflection instanceof \ReflectionMethod) {
            // the attributes of the method itself, not the ones of its parameters
            $attributes = array_filter(
                $this->attributeReader->readMethod($reflection),
                static fn (AttributeInterface $attribute): bool => !$attribute instanceof OA\AbstractAttribute || !$attribute->getReflector() instanceof \ReflectionParameter,
            );
        } else {
            $attributes = $this->attributeReader->read($reflection);
        }

        foreach ($attributes as $attribute) {
            if ($attribute instanceof OA\Property) {
                return $attribute;
            }
        }

        return null;
    }
}
