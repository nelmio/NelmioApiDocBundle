<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\OpenApiPhp;

use OpenApi\Contracts\AttributeInterface;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use OpenApi\Undefined;

/**
 * Helpers to find or create the spec attributes of a {@see Specification} under construction.
 *
 * Every "get" helper returns the existing attribute when there is one, and creates (and attaches)
 * a new one otherwise.
 *
 * @internal
 */
final class Util
{
    /**
     * All the HTTP methods an operation can be described for.
     */
    public const OPERATIONS = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head', 'trace', 'query'];

    /**
     * The prefix of a reference to a component schema.
     */
    public const SCHEMA_REF = '#/components/schemas/';

    private static ?ArrayParser $parser = null;

    /**
     * Whether a value is unset: `null`, or `Undefined::UNDEFINED` for the fields that distinguish an
     * explicit `null` from an unset value.
     */
    public static function isDefault(mixed $value): bool
    {
        return null === $value || Undefined::UNDEFINED === $value;
    }

    /**
     * Adds an attribute to the specification (into the bucket of its type) and returns it.
     *
     * @template T of AttributeInterface
     *
     * @param T $attribute
     *
     * @return T
     */
    private static function add(Specification $specification, AttributeInterface $attribute): AttributeInterface
    {
        $specification->add($attribute);

        return $attribute;
    }

    /**
     * The operation of a path and an HTTP method.
     */
    public static function getOperation(Specification $specification, string $path, string $method): OA\Operation
    {
        $method = strtolower($method);

        foreach ($specification->operations as $operation) {
            if ($operation->path === $path && $operation->method === $method) {
                return $operation;
            }
        }

        return self::add($specification, new OA\Operation(path: $path, method: $method));
    }

    /**
     * The operations already described for a path.
     *
     * @return list<OA\Operation>
     */
    public static function getOperations(Specification $specification, string $path): array
    {
        return array_values(array_filter(
            $specification->operations,
            static fn (OA\Operation $operation): bool => $operation->path === $path,
        ));
    }

    /**
     * The path item of a path (its fields shared by all its operations).
     */
    public static function getPathItem(Specification $specification, string $path): OA\PathItem
    {
        foreach ($specification->pathItems as $pathItem) {
            if ($pathItem->path === $path) {
                return $pathItem;
            }
        }

        $pathItem = new OA\PathItem();
        $pathItem->path = $path;

        return self::add($specification, $pathItem);
    }

    public static function getTag(Specification $specification, string $name): OA\Tag
    {
        foreach ($specification->tags as $tag) {
            if ($tag->name === $name) {
                return $tag;
            }
        }

        return self::add($specification, new OA\Tag(name: $name));
    }

    public static function hasSchema(Specification $specification, string $name): bool
    {
        return null !== self::findSchema($specification, $name);
    }

    /**
     * The component schema of the given name.
     */
    public static function getSchema(Specification $specification, string $name): OA\Schema
    {
        return self::findSchema($specification, $name) ?? self::add($specification, new OA\Schema(component: $name));
    }

    public static function getSecurityScheme(Specification $specification, string $name): OA\Security\Scheme
    {
        foreach ($specification->securitySchemes as $scheme) {
            if ($scheme->component === $name) {
                return $scheme;
            }
        }

        return self::add($specification, new OA\Security\Scheme(component: $name));
    }

    /**
     * The property of a schema.
     */
    public static function getProperty(OA\Schema $schema, string $name): OA\Property
    {
        foreach ($schema->properties ?? [] as $property) {
            if ($property->property === $name) {
                return $property;
            }
        }

        $property = new OA\Property(property: $name, schema: new OA\Schema());
        $schema->properties ??= [];
        $schema->properties[] = $property;

        return $property;
    }

    /**
     * The schema of the property of a schema; what property and type describers describe.
     */
    public static function getPropertySchema(OA\Schema $schema, string $name): OA\Schema
    {
        $property = self::getProperty($schema, $name);

        return $property->schema ??= new OA\Schema();
    }

    /**
     * The name of the property holding the given schema, if any.
     */
    public static function getSchemaPropertyName(OA\Schema $schema, OA\Schema $property): ?string
    {
        foreach ($schema->properties ?? [] as $schemaProperty) {
            if ($schemaProperty->schema === $property) {
                return $schemaProperty->property;
            }
        }

        return null;
    }

    public static function getOperationParameter(OA\Operation $operation, string $name, string $in): OA\Parameter
    {
        foreach ($operation->parameters ?? [] as $parameter) {
            if ($parameter->name === $name && $parameter->in === $in) {
                return $parameter;
            }
        }

        $parameter = new OA\Parameter(name: $name, in: $in);
        $operation->parameters ??= [];
        $operation->parameters[] = $parameter;

        return $parameter;
    }

    public static function getResponse(OA\Operation $operation, string|int $code): OA\Response
    {
        foreach ($operation->responses ?? [] as $response) {
            if ((string) $response->response === (string) $code) {
                return $response;
            }
        }

        $response = new OA\Response(response: $code);
        $operation->responses ??= [];
        $operation->responses[] = $response;

        return $response;
    }

    public static function getRequestBody(OA\Operation $operation): OA\RequestBody
    {
        return $operation->requestBody ??= new OA\RequestBody();
    }

    public static function getMediaType(OA\Response|OA\RequestBody|OA\Parameter|OA\Header $parent, string $mediaType): OA\MediaType
    {
        foreach ($parent->content ?? [] as $content) {
            if ($content->mediaType === $mediaType) {
                return $content;
            }
        }

        $content = new OA\MediaType(mediaType: $mediaType);
        $parent->content ??= [];
        $parent->content[] = $content;

        return $content;
    }

    /**
     * Sets a field when it is still unset.
     */
    public static function modifyAnnotationValue(AttributeInterface $attribute, string $field, mixed $value): void
    {
        if (!self::isDefault($attribute->{$field})) {
            return;
        }

        $attribute->{$field} = $value;
    }

    /**
     * Merges an OpenAPI array, or another attribute of the same kind, into an attribute.
     *
     * Without `$overwrite`, only unset fields are set; with it, set fields are replaced. Keyed lists
     * (properties, parameters, responses, content, tags, ...) are merged item by item, lists of
     * scalars are merged into a list of unique values, other lists are appended to.
     *
     * @param array<mixed>|\ArrayObject<array-key, mixed>|AttributeInterface $from
     */
    public static function merge(AttributeInterface $attribute, array|\ArrayObject|AttributeInterface $from, bool $overwrite = false): void
    {
        if ($from instanceof \ArrayObject) {
            $from = $from->getArrayCopy();
        }

        if (\is_array($from)) {
            if ($attribute instanceof OA\Property) {
                $attribute->schema ??= new OA\Schema();
                self::merge($attribute->schema, $from, $overwrite);

                return;
            }

            if (!$attribute instanceof OA\AbstractAttribute) {
                throw new \InvalidArgumentException(\sprintf('Merging an array into "%s" is not supported.', $attribute::class));
            }

            $from = self::getParser()->parseAttribute($attribute::class, self::normalize($from));
        }

        self::mergeAttribute($attribute, $from, $overwrite);
    }

    /**
     * Merges a whole OpenAPI document (as an array) into a specification.
     *
     * @param array<mixed>|\ArrayObject<array-key, mixed> $document
     */
    public static function mergeDocument(Specification $specification, array|\ArrayObject $document, bool $overwrite = false): void
    {
        if ($document instanceof \ArrayObject) {
            $document = $document->getArrayCopy();
        }

        $parsed = self::getParser()->parse(self::normalize($document));

        self::mergeAttribute($specification->openapi, $parsed->openapi, $overwrite);

        if (null !== $parsed->info) {
            if (null === $specification->info) {
                $specification->add($parsed->info);
            } else {
                self::mergeAttribute($specification->info, $parsed->info, $overwrite);
            }
        }

        $specification->servers = self::mergeList($specification->servers, $parsed->servers, $overwrite);
        $specification->tags = self::mergeList($specification->tags, $parsed->tags, $overwrite);

        foreach ($parsed->externalDocs as $externalDocs) {
            if ([] === $specification->externalDocs) {
                $specification->add($externalDocs);
            } else {
                self::mergeAttribute($specification->externalDocs[0], $externalDocs, $overwrite);
            }
        }

        foreach ($parsed->operations as $operation) {
            if (null === $operation->path || null === $operation->method) {
                $specification->add($operation);

                continue;
            }

            self::mergeAttribute(self::getOperation($specification, $operation->path, $operation->method), $operation, $overwrite);
        }

        foreach ($parsed->pathItems as $pathItem) {
            if (null === $pathItem->path) {
                $specification->add($pathItem);

                continue;
            }

            self::mergeAttribute(self::getPathItem($specification, $pathItem->path), $pathItem, $overwrite);
        }

        foreach (['schemas', 'responses', 'parameters', 'requestBodies', 'headers', 'securitySchemes', 'links', 'examples', 'mediaTypes', 'callbacks'] as $bucket) {
            foreach ($parsed->{$bucket} as $component) {
                $existing = null;
                foreach ($specification->{$bucket} as $candidate) {
                    if (null !== $component->component && $candidate->component === $component->component) {
                        $existing = $candidate;

                        break;
                    }
                }

                if (null === $existing) {
                    $specification->add($component);
                } else {
                    self::mergeAttribute($existing, $component, $overwrite);
                }
            }
        }

        $specification->componentsX = $overwrite
            ? [...$specification->componentsX, ...$parsed->componentsX]
            : [...$parsed->componentsX, ...$specification->componentsX];
    }

    /**
     * Merges an attribute into another one of the same kind.
     */
    public static function mergeAttribute(AttributeInterface $attribute, AttributeInterface $from, bool $overwrite = false): void
    {
        foreach (self::publicFields($from) as $field => $value) {
            if (!property_exists($attribute, $field) || self::isUnset($from, $field, $value)) {
                continue;
            }

            $current = $attribute->{$field};

            if (self::isUnset($attribute, $field, $current) || ([] === $current && [] !== $value)) {
                $attribute->{$field} = $value;

                continue;
            }

            if ([] === $value) {
                continue;
            }

            if ($current instanceof AttributeInterface && $value instanceof AttributeInterface && $current::class === $value::class) {
                self::mergeAttribute($current, $value, $overwrite);

                continue;
            }

            if (\is_array($current) && \is_array($value)) {
                $attribute->{$field} = self::mergeArray($field, $current, $value, $overwrite);

                continue;
            }

            if ($overwrite) {
                $attribute->{$field} = $value;
            }
        }
    }

    /**
     * Whether the field of an attribute holds its default value: `Undefined::UNDEFINED` for the fields
     * that take an explicit `null` (`default`, `example`, ...), `null` for the others.
     */
    private static function isUnset(AttributeInterface $attribute, string $field, mixed $value): bool
    {
        if (Undefined::UNDEFINED === $value) {
            return true;
        }

        return null === $value && Undefined::UNDEFINED !== self::fieldDefault($attribute::class, $field);
    }

    private static function fieldDefault(string $class, string $field): mixed
    {
        static $defaults = [];

        if (!isset($defaults[$class])) {
            $defaults[$class] = [];
            $reflection = new \ReflectionClass($class);
            foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
                if ($property->hasDefaultValue()) {
                    $defaults[$class][$property->getName()] = $property->getDefaultValue();
                }
            }
            foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
                if ($parameter->isPromoted() && $parameter->isDefaultValueAvailable()) {
                    $defaults[$class][$parameter->getName()] = $parameter->getDefaultValue();
                }
            }
        }

        return $defaults[$class][$field] ?? null;
    }

    /**
     * A string identifying the content of an attribute: two attributes with the same fields have the same fingerprint.
     */
    public static function fingerprint(AttributeInterface $attribute): string
    {
        return json_encode(self::toArray($attribute), \JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    private static function toArray(AttributeInterface $attribute): array
    {
        $data = ['@' => $attribute::class];
        foreach (self::publicFields($attribute) as $field => $value) {
            if (self::isDefault($value) || [] === $value) {
                continue;
            }

            $data[$field] = self::valueToArray($value);
        }

        return $data;
    }

    private static function valueToArray(mixed $value): mixed
    {
        if ($value instanceof AttributeInterface) {
            return self::toArray($value);
        }

        if (\is_array($value)) {
            return array_map(self::valueToArray(...), $value);
        }

        if ($value instanceof \UnitEnum) {
            return $value::class.'::'.$value->name;
        }

        return \is_object($value) ? $value::class : $value;
    }

    /**
     * Turns the JSON-ish array of a configuration (which may hold objects or `\ArrayObject`s) into plain arrays.
     *
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private static function normalize(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($value instanceof \ArrayObject) {
                $value = $value->getArrayCopy();
            } elseif ($value instanceof \stdClass) {
                $value = (array) $value;
            }

            $data[$key] = \is_array($value) ? self::normalize($value) : $value;
        }

        return $data;
    }

    /**
     * @param array<mixed> $current
     * @param array<mixed> $value
     *
     * @return array<mixed>
     */
    private static function mergeArray(string $field, array $current, array $value, bool $overwrite): array
    {
        if (array_is_list($current) && array_is_list($value)) {
            if (self::isListOfAttributes($current) || self::isListOfAttributes($value)) {
                return self::mergeList($current, $value, $overwrite);
            }

            if (self::isListOfScalars($current) && self::isListOfScalars($value)) {
                return array_values(array_unique(array_merge($current, $value), \SORT_REGULAR));
            }

            return $overwrite ? $value : $current;
        }

        // maps (vendor extensions, scopes, ...)
        if ('x' === $field) {
            return $overwrite ? $value + $current : $current + $value;
        }

        return $overwrite ? array_replace($current, $value) : $current + $value;
    }

    /**
     * Merges two lists of attributes, item by item for the items that can be told apart.
     *
     * @param list<mixed> $current
     * @param list<mixed> $value
     *
     * @return list<mixed>
     */
    public static function mergeList(array $current, array $value, bool $overwrite = false): array
    {
        foreach ($value as $item) {
            $key = $item instanceof AttributeInterface ? self::identity($item) : null;
            if (null !== $key) {
                foreach ($current as $existing) {
                    if ($existing instanceof AttributeInterface && $existing::class === $item::class && self::identity($existing) === $key) {
                        self::mergeAttribute($existing, $item, $overwrite);

                        continue 2;
                    }
                }
            }

            $current[] = $item;
        }

        return $current;
    }

    /**
     * What tells an attribute apart from its siblings in a list, if anything.
     */
    private static function identity(AttributeInterface $item): ?string
    {
        $key = match (true) {
            $item instanceof OA\Property => $item->property,
            $item instanceof OA\Parameter => null !== $item->ref ? '$ref:'.$item->getRefValue() : (null === $item->name ? null : $item->name.'|'.$item->in),
            $item instanceof OA\Response => null === $item->response ? null : (string) $item->response,
            $item instanceof OA\MediaType => $item->mediaType,
            $item instanceof OA\Header => $item->header,
            $item instanceof OA\Tag => $item->name,
            $item instanceof OA\Server => $item->url,
            $item instanceof OA\Example => $item->example,
            $item instanceof OA\Link => $item->link,
            $item instanceof OA\Encoding => $item->encoding,
            $item instanceof OA\Flow => $item->flow,
            $item instanceof OA\ServerVariable => $item->serverVariable,
            default => null,
        };

        return \is_string($key) ? $key : null;
    }

    /**
     * @param array<mixed> $list
     */
    private static function isListOfAttributes(array $list): bool
    {
        foreach ($list as $item) {
            if (!$item instanceof AttributeInterface) {
                return false;
            }
        }

        return [] !== $list;
    }

    /**
     * @param array<mixed> $list
     */
    private static function isListOfScalars(array $list): bool
    {
        foreach ($list as $item) {
            if (null !== $item && !\is_scalar($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private static function publicFields(object $object): array
    {
        static $reader = null;
        $reader ??= \Closure::bind(static fn (object $object): array => get_object_vars($object), null, null);

        return $reader($object);
    }

    private static function findSchema(Specification $specification, string $name): ?OA\Schema
    {
        foreach ($specification->schemas as $schema) {
            if ($schema->component === $name) {
                return $schema;
            }
        }

        return null;
    }

    private static function getParser(): ArrayParser
    {
        return self::$parser ??= new ArrayParser();
    }
}
