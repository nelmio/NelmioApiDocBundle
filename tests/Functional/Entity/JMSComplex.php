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

use JMS\Serializer\Annotation as Serializer;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Spec as OAS;

#[Serializer\ExclusionPolicy('all')]
#[OAS\Schema(
    required: ['id', 'user'],
    properties: [
        new OAS\Property(
            property: 'virtual',
            schema: new OAS\Schema(ref: new Model(type: JMSUser::class))
        ),
    ],
)]
class JMSComplex
{
    #[Serializer\Type('integer')]
    #[Serializer\Expose]
    #[Serializer\Groups(['list'])]
    private $id;

    #[OAS\Property(schema: new OAS\Schema(ref: new Model(type: JMSUser::class)))]
    #[Serializer\Expose]
    #[Serializer\Groups(['details'])]
    #[Serializer\SerializedName('user')]
    private $User;

    #[Serializer\Type('string')]
    #[Serializer\Expose]
    #[Serializer\Groups(['list'])]
    private $name;

    #[Serializer\VirtualProperty]
    #[Serializer\Expose]
    #[Serializer\Groups(['list'])]
    #[OAS\Property(schema: new OAS\Schema(ref: new Model(type: JMSUser::class)))]
    public function getVirtualFriend(): void
    {
    }
}
