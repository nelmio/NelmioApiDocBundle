<?php

namespace Nelmio\ApiDocBundle\Tests\Functional\ModelDescriber\Fixtures;

use OpenApi\Spec as OAS;
#[OAS\Schema(properties: [
    new OAS\Property(property: 'id', schema: new OAS\Schema(type: 'string', example: '8a8f8e8e-8e8e-8e8e-8e8e-8e8e8e8e8e8e')),
    new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', example: 'Agency Name')),
    new OAS\Property(property: 'addedAt', schema: new OAS\Schema(type: 'integer', example: 1631610000)),
])]
class Issue2286
{
    public function addedAt(): int
    {
        return 1;
    }
}