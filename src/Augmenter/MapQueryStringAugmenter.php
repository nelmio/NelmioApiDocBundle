<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Nelmio\ApiDocBundle\Attribute;
namespace Nelmio\ApiDocBundle\Augmenter;

use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use Nelmio\ApiDocBundle\RouteDescriber\RouteArgumentDescriber\SymfonyMapQueryStringDescriber;
use OpenApi\Augmenter\Group;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use OpenApi\Utils\PipeInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * An augmenter that adds query parameters to operations that have a MapQueryString attribute.
 * An augmenter is used to ensure that a Model has been created.
 *
 * @see SymfonyMapQueryStringDescriber
 *
 * @implements PipeInterface<Specification>
 */
final class MapQueryStringAugmenter implements PipeInterface
{
    public function __invoke(mixed $payload): mixed
    {
        \assert($payload instanceof Specification);

        foreach ($payload->operations as $operation) {
            $mapQueryStringContexts = $operation->getMeta(SymfonyMapQueryStringDescriber::CONTEXT_KEY);
            if (null === $mapQueryStringContexts) {
                continue;
            }

            if (!\is_array($mapQueryStringContexts)) {
                throw new \LogicException(\sprintf('MapQueryString contexts not found for operation "%s"', $operation->operationId));
            }

            foreach ($mapQueryStringContexts as $mapQueryStringContext) {
                $this->addQueryParameters($payload, $operation, $mapQueryStringContext);
            }
        }

        return null;
    }

    public function group(): Group
    {
        return Group::Augment;
    }

    /**
     * @param array<string, mixed> $mapQueryStringContext
     */
    private function addQueryParameters(Specification $specification, OA\Operation $operation, array $mapQueryStringContext): void
    {
        $argumentMetaData = $mapQueryStringContext[SymfonyMapQueryStringDescriber::CONTEXT_ARGUMENT_METADATA];
        if (!$argumentMetaData instanceof ArgumentMetadata) {
            throw new \LogicException(\sprintf('MapQueryString ArgumentMetaData not found for operation "%s"', $operation->operationId));
        }

        $modelRef = $mapQueryStringContext[SymfonyMapQueryStringDescriber::CONTEXT_MODEL_REF];
        if (!isset($modelRef)) {
            throw new \LogicException(\sprintf('MapQueryString Model reference not found for operation "%s"', $operation->operationId));
        }

        $nativeModelName = str_replace(Util::SCHEMA_REF, '', $modelRef);

        $schemaModel = Util::getSchema($specification, $nativeModelName);

        // There are no properties to map to query parameters
        if (null === $schemaModel->properties) {
            return;
        }

        $isModelOptional = $argumentMetaData->hasDefaultValue() || $argumentMetaData->isNullable();

        foreach ($schemaModel->properties as $property) {
            $propertySchema = $property->schema ?? new OA\Schema();

            $name = 'array' === $propertySchema->type
                ? $property->property.'[]'
                : $property->property;

            $operationParameter = Util::getOperationParameter($operation, $name, 'query');

            $schema = $propertySchema->copy();

            Util::modifyAnnotationValue($operationParameter, 'schema', $schema);
            Util::modifyAnnotationValue($operationParameter, 'name', $property->property);
            Util::modifyAnnotationValue($operationParameter, 'description', $schema->description);
            Util::modifyAnnotationValue($operationParameter, 'deprecated', $schema->deprecated);
            Util::modifyAnnotationValue($operationParameter, 'example', $schema->example);

            if ($isModelOptional) {
                Util::modifyAnnotationValue($operationParameter, 'required', false);
            } elseif (\is_array($schemaModel->required) && \in_array($property->property, $schemaModel->required, true)) {
                Util::modifyAnnotationValue($operationParameter, 'required', true);
            } else {
                Util::modifyAnnotationValue($operationParameter, 'required', false);
            }
        }
    }
}
