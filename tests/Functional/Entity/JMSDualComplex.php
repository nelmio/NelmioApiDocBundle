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

class JMSDualComplex
{
    #[Serializer\Type('integer')]
    private $id;

    #[OAS\Property(schema: new OAS\Schema(ref: new Model(type: JMSComplex::class)))]
    private $complex;

    #[OAS\Property(schema: new OAS\Schema(ref: new Model(type: JMSUser::class)))]
    private $user;
}
