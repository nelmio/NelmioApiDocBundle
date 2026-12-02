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

use OpenApi\Spec\Operation as BaseOperation;

/**
 * Describes the operations of a route, for every HTTP method the route accepts.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class Operation extends BaseOperation
{
}
