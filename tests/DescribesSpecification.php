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

use OpenApi\Specification;

/**
 * Describes, for `OpenApiBuilder::build()`, the content of a specification a test built beforehand.
 */
final class DescribesSpecification
{
    /**
     * @return \Closure(Specification): void
     */
    public static function from(Specification $built): \Closure
    {
        return static function (Specification $specification) use ($built): void {
            $specification->add($built->openapi);
            if (null !== $built->info) {
                $specification->add($built->info);
            }

            foreach (['servers', 'tags', 'externalDocs', 'pathItems', 'operations', 'schemas', 'responses', 'parameters', 'requestBodies', 'headers', 'securitySchemes', 'links', 'examples', 'mediaTypes', 'callbacks', 'attachables'] as $bucket) {
                $specification->add(...$built->{$bucket});
            }

            $specification->componentsX = $built->componentsX;
        };
    }
}
