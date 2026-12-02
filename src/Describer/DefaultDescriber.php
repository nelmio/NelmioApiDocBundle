<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Describer;

use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Spec as OA;
use OpenApi\Specification;

/**
 * Makes the swagger documentation valid even if there are missing fields.
 *
 * @author Ener-Getick <egetick@gmail.com>
 */
final class DefaultDescriber implements DescriberInterface
{
    public function describe(Specification $specification): void
    {
        // Info
        $info = $specification->info ??= new OA\Info();
        if (null === $info->title) {
            $info->title = '';
        }
        if (null === $info->version) {
            $info->version = '0.0.0';
        }

        // Operations
        foreach ($specification->operations as $operation) {
            if (null === $operation->responses || [] === $operation->responses) {
                $response = Util::getResponse($operation, 'default');
                $response->description = '';
            }
        }
    }
}
