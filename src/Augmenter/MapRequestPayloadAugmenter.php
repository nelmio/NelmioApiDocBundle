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
use Nelmio\ApiDocBundle\RouteDescriber\RouteArgumentDescriber\SymfonyMapRequestPayloadDescriber;
use OpenApi\Augmenter\Group;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use OpenApi\Utils\PipeInterface;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * An augmenter that adds the request body of operations that have a MapRequestPayload attribute.
 * An augmenter is used to ensure that a Model has been created.
 *
 * @see SymfonyMapRequestPayloadDescriber
 *
 * @implements PipeInterface<Specification>
 */
final class MapRequestPayloadAugmenter implements PipeInterface
{
    public function __invoke(mixed $payload): mixed
    {
        \assert($payload instanceof Specification);

        foreach ($payload->operations as $operation) {
            $argumentMetaData = $operation->getMeta(SymfonyMapRequestPayloadDescriber::CONTEXT_ARGUMENT_METADATA);
            if (null === $argumentMetaData) {
                continue;
            }

            if (!$argumentMetaData instanceof ArgumentMetadata) {
                throw new \LogicException(\sprintf('MapRequestPayload ArgumentMetaData not found for operation "%s"', $operation->operationId));
            }

            /** @var MapRequestPayload $attribute */
            if (!$attribute = $argumentMetaData->getAttributes(MapRequestPayload::class, ArgumentMetadata::IS_INSTANCEOF)[0] ?? null) {
                throw new \LogicException(\sprintf('Operation "%s" does not contain attribute of "%s', $operation->operationId, MapRequestPayload::class));
            }

            $modelRef = $operation->getMeta(SymfonyMapRequestPayloadDescriber::CONTEXT_MODEL_REF);
            if (null === $modelRef) {
                throw new \LogicException(\sprintf('MapRequestPayload Model reference not found for operation "%s"', $operation->operationId));
            }

            $requestBody = Util::getRequestBody($operation);
            Util::modifyAnnotationValue($requestBody, 'required', !($argumentMetaData->hasDefaultValue() || $argumentMetaData->isNullable()));

            $formats = $attribute->acceptFormat;
            if (!\is_array($formats)) {
                $formats = [$attribute->acceptFormat ?? 'json'];
            }

            foreach ($formats as $format) {
                if (null !== $requestBody->content && [] !== $requestBody->content) {
                    $multipartMediaType = $this->findMultipartFormData($requestBody);

                    if (null !== $multipartMediaType) {
                        $existingSchema = $multipartMediaType->schema ??= new OA\Schema();

                        if (null !== $existingSchema->properties) {
                            $fileSchema = new OA\Schema(type: 'object', properties: $existingSchema->properties);
                            $refSchema = new OA\Schema(ref: $modelRef);

                            $existingSchema->properties = null;
                            $existingSchema->type = null;
                            $existingSchema->allOf = [$refSchema, $fileSchema];
                        }
                    }

                    continue;
                }

                $contentSchema = $this->getContentSchemaForType($requestBody, $format);
                if ('array' === $argumentMetaData->getType()) {
                    $contentSchema->type = 'array';
                    $contentSchema->items = new OA\Schema(ref: $modelRef);
                } else {
                    Util::modifyAnnotationValue($contentSchema, 'ref', $modelRef);
                }

                if ($argumentMetaData->isNullable()) {
                    $contentSchema->nullable = true;
                }
            }
        }

        return null;
    }

    public function group(): Group
    {
        return Group::Augment;
    }

    private function findMultipartFormData(OA\RequestBody $requestBody): ?OA\MediaType
    {
        foreach ($requestBody->content ?? [] as $mediaType) {
            if ($mediaType instanceof OA\MediaType && 'multipart/form-data' === $mediaType->mediaType) {
                return $mediaType;
            }
        }

        return null;
    }

    private function getContentSchemaForType(OA\RequestBody $requestBody, string $type): OA\Schema
    {
        $contentType = match ($type) {
            'json' => 'application/json',
            'xml' => 'application/xml',
            default => throw new \InvalidArgumentException('Unsupported media type'),
        };

        $mediaType = Util::getMediaType($requestBody, $contentType);

        return $mediaType->schema ??= new OA\Schema();
    }
}
