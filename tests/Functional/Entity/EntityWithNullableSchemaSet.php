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

use OpenApi\Spec as OAS;

class EntityWithNullableSchemaSet
{
    /**
     * @var ?string
     */
    #[OAS\Property]
    public $nullablePropertyNullableNotSet;

    /**
     * @var ?string
     */
    #[OAS\Property(schema: new OAS\Schema(nullable: false))]
    public $nullablePropertyNullableFalseSet;

    /**
     * @var ?string
     */
    #[OAS\Property(schema: new OAS\Schema(nullable: true))]
    public $nullablePropertyNullableTrueSet;

    /**
     * @var string
     */
    #[OAS\Property]
    public $nonNullablePropertyNullableNotSet;

    /**
     * @var string
     */
    #[OAS\Property(schema: new OAS\Schema(nullable: false))]
    public $nonNullablePropertyNullableFalseSet;

    /**
     * @var string
     */
    #[OAS\Property(schema: new OAS\Schema(nullable: true))]
    public $nonNullablePropertyNullableTrueSet;
}
