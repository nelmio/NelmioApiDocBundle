<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional\Entity\QueryModel;

use OpenApi\Spec as OAS;

class ArrayQueryModel
{
    /**
     * @var list<int>
     */
    public array $ids;
    /**
     * @var list<int> $productIds
     */
    #[OAS\Property(schema: new OAS\Schema(description: 'List of product ids', type: 'array', items: new OAS\Schema\Items(type: 'integer')))]
    private array $productIds;

    /**
     * @return list<int>
     */
    public function getProductIds(): array
    {
        return $this->productIds;
    }
}
