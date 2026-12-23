<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\RouteDescriber\RouteArgumentDescriber;

use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Spec as OA;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

final class SymfonyMapUploadedFileDescriber implements RouteArgumentDescriberInterface
{
    public const CONTEXT_ARGUMENT_METADATA = 'nelmio_api_doc_bundle.argument_metadata.'.self::class;
    public const CONTEXT_MODEL_REF = 'nelmio_api_doc_bundle.model_ref.'.self::class;

    public function describe(ArgumentMetadata $argumentMetadata, OA\Operation $operation): void
    {
        if (!$attribute = $argumentMetadata->getAttributes(MapUploadedFile::class, ArgumentMetadata::IS_INSTANCEOF)[0] ?? null) {
            return;
        }

        $name = $attribute->name ?? $argumentMetadata->getName();
        $body = Util::getRequestBody($operation);

        $mediaType = Util::getMediaType($body, 'multipart/form-data');

        $schema = $mediaType->schema ??= new OA\Schema(type: 'object');

        $property = Util::getPropertySchema($schema, $name);
        if ($argumentMetadata->isVariadic() || 'array' === $argumentMetadata->getType()) {
            Util::modifyAnnotationValue($property, 'type', 'array');
            Util::modifyAnnotationValue($property, 'items', new OA\Schema(type: 'string', format: 'binary'));
        } else {
            Util::modifyAnnotationValue($property, 'type', 'string');
            Util::modifyAnnotationValue($property, 'format', 'binary');
        }
    }
}
