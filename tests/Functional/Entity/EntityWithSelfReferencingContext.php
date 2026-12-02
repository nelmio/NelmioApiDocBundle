<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional\Entity;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use OpenApi\Spec as OAS;

class EntityWithSelfReferencingContext
{
    #[OAS\Property(schema: new OAS\Schema(type: 'object', additionalProperties: new OAS\Schema\AdditionalProperties(type: 'array', items: new OAS\Schema\Items(type: 'string'))))]
    public ?array $permissions = null;

    #[Context([AbstractObjectNormalizer::ENABLE_MAX_DEPTH => true])]
    public ?EntityWithSelfReferencingContext $parent = null;
}
