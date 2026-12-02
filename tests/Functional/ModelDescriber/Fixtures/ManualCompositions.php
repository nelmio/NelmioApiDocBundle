<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional\ModelDescriber\Fixtures;

use OpenApi\Spec as OAS;

class ManualCompositions
{
    public function __construct(
        #[OAS\Property(schema: new OAS\Schema(oneOf: [
            new OAS\Schema(title: 'title for int', type: 'integer'),
            new OAS\Schema(title: 'title for string', type: 'string'),
        ]))]
        public int|string $oneOf,
        #[OAS\Property(schema: new OAS\Schema(anyOf: [
            new OAS\Schema(type: 'integer', minimum: 1),
            new OAS\Schema(type: 'string', minLength: 1),
        ]))]
        public int|string $anyOf,
        #[OAS\Property(schema: new OAS\Schema(description: 'A referenced class', allOf: [
            new OAS\Schema(ref: '#/components/schemas/SomeRefClass'),
        ]))]
        public SomeRefClass $allOf,
    ) {
    }
}
