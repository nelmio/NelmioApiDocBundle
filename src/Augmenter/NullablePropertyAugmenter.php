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

use OpenApi\Augmenter\Group;
use OpenApi\Specification;
use OpenApi\Utils\PipeInterface;

/**
 * Augmenter to clean up the generated OpenAPI documentation for nullable properties.
 *
 * @implements PipeInterface<Specification>
 */
final class NullablePropertyAugmenter implements PipeInterface
{
    public function __invoke(mixed $payload): mixed
    {
        \assert($payload instanceof Specification);

        foreach ($payload->schemas as $schema) {
            foreach ($schema->properties ?? [] as $property) {
                // if already false mark it as unset (so it does not show up as `nullable: false`)
                if (false === $property->schema?->nullable) {
                    $property->schema->nullable = null;
                }
            }
        }

        return null;
    }

    public function group(): Group
    {
        return Group::Augment;
    }
}
