<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\RouteDescriber;

use FOS\RestBundle\Controller\Annotations\AbstractScalarParam;
use FOS\RestBundle\Controller\Annotations\QueryParam;
use FOS\RestBundle\Controller\Annotations\RequestParam;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use Symfony\Component\Routing\Route;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\DateTime;
use Symfony\Component\Validator\Constraints\Regex;

final class FosRestDescriber implements RouteDescriberInterface
{
    use RouteDescriberTrait;

    /**
     * @param string[] $mediaTypes
     */
    public function __construct(
        private array $mediaTypes,
    ) {
    }

    public function describe(Specification $specification, Route $route, \ReflectionMethod $reflectionMethod): void
    {
        $attributes = $this->getAttributes($reflectionMethod, RequestParam::class);
        $attributes = array_merge($attributes, $this->getAttributes($reflectionMethod, QueryParam::class));

        foreach ($this->getOperations($specification, $route) as $operation) {
            foreach ($attributes as $attribute) {
                $parameterName = $attribute->key ?? $attribute->getName(); // the key used by fosrest

                if ($attribute instanceof QueryParam) {
                    $name = $parameterName.($attribute->map ? '[]' : '');
                    $parameter = Util::getOperationParameter($operation, $name, 'query');
                    $parameter->allowEmptyValue = $attribute->nullable && $attribute->allowBlank;

                    $parameter->required = !$attribute->nullable && $attribute->strict;

                    if (Util::isDefault($parameter->description)) {
                        $parameter->description = $attribute->description;
                    }

                    if ($attribute->map) {
                        $parameter->explode = true;
                    }

                    $schema = $parameter->schema ??= new OA\Schema();
                    $this->describeCommonSchemaFromAttribute($schema, $attribute, $reflectionMethod);
                } else {
                    $requestBody = Util::getRequestBody($operation);
                    foreach ($this->mediaTypes as $mediaType) {
                        $contentSchema = $this->getContentSchemaForType($requestBody, $mediaType);
                        $schema = Util::getPropertySchema($contentSchema, $parameterName);

                        if (!$attribute->nullable && $attribute->strict) {
                            $requiredParameters = \is_array($contentSchema->required) ? $contentSchema->required : [];
                            $requiredParameters[] = $parameterName;

                            $contentSchema->required = array_values(array_unique($requiredParameters));
                        }
                        $this->describeCommonSchemaFromAttribute($schema, $attribute, $reflectionMethod);
                    }
                }
            }
        }
    }

    /**
     * @param mixed $requirements Value to retrieve a pattern from
     */
    private function getPattern(mixed $requirements): ?string
    {
        if (\is_array($requirements) && isset($requirements['rule'])) {
            return (string) $requirements['rule'];
        }

        if (\is_string($requirements)) {
            return $requirements;
        }

        if ($requirements instanceof Regex) {
            return $requirements->getHtmlPattern();
        }

        return null;
    }

    /**
     * @param mixed $requirements Value to retrieve a format from
     */
    private function getFormat(mixed $requirements): ?string
    {
        if ($requirements instanceof Constraint && !$requirements instanceof Regex) {
            if ($requirements instanceof DateTime) {
                // As defined per RFC3339
                if (\DateTime::RFC3339 === $requirements->format || 'c' === $requirements->format) {
                    return 'date-time';
                }

                if ('Y-m-d' === $requirements->format) {
                    return 'date';
                }

                return null;
            }

            $reflectionClass = new \ReflectionClass($requirements);

            return $reflectionClass->getShortName();
        }

        return null;
    }

    /**
     * @param mixed $requirements Value to retrieve an enum from
     *
     * @return mixed[]|null
     */
    private function getEnum(mixed $requirements, \ReflectionMethod $reflectionMethod): ?array
    {
        if (!$requirements instanceof Choice) {
            return null;
        }

        if (null === $requirements->callback) {
            return $requirements->choices;
        }

        if (\is_callable($choices = $requirements->callback)
            || \is_callable($choices = [$reflectionMethod->class, $requirements->callback])
        ) {
            return $choices();
        }

        return null;
    }

    private function getContentSchemaForType(OA\RequestBody $requestBody, string $type): OA\Schema
    {
        switch ($type) {
            case 'json':
                $contentType = 'application/json';

                break;
            case 'xml':
                $contentType = 'application/xml';

                break;
            default:
                throw new \InvalidArgumentException('Unsupported media type');
        }

        $exists = false;
        foreach ($requestBody->content ?? [] as $mediaType) {
            if ($mediaType->mediaType === $contentType) {
                $exists = true;

                break;
            }
        }

        $mediaType = Util::getMediaType($requestBody, $contentType);
        if (!$exists) {
            $mediaType->schema = new OA\Schema(type: 'object');
        }

        return $mediaType->schema ??= new OA\Schema();
    }

    private function describeCommonSchemaFromAttribute(OA\Schema $schema, AbstractScalarParam $attribute, \ReflectionMethod $reflectionMethod): void
    {
        $schema->default = $attribute->getDefault();

        if (null === $schema->type) {
            $schema->type = $attribute->map ? 'array' : 'string';
        }

        if ($attribute->map) {
            $schema->type = 'array';
            $schema->items ??= new OA\Schema();
        }

        $pattern = $this->getPattern($attribute->requirements);
        if (null !== $pattern) {
            $schema->pattern = $pattern;
        }

        $format = $this->getFormat($attribute->requirements);
        if (null !== $format) {
            $schema->format = $format;
        }

        $enum = $this->getEnum($attribute->requirements, $reflectionMethod);
        if (null !== $enum) {
            if ($attribute->requirements instanceof Choice) {
                if ($attribute->requirements->multiple) {
                    $schema->type = 'array';
                    $schema->items = new OA\Schema(type: 'string', enum: $enum);
                } else {
                    $schema->enum = $enum;
                }
            }
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $className
     *
     * @return T[]
     */
    private function getAttributes(\ReflectionMethod $reflection, string $className): array
    {
        $attributes = [];
        foreach ($reflection->getAttributes($className, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            $attributes[] = $attribute->newInstance();
        }

        return $attributes;
    }
}
