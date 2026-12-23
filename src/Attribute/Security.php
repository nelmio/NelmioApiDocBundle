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

/**
 * Adds a security requirement to an operation (or to every operation of a controller).
 *
 * `#[Security(name: null)]` removes the security requirements of the operation.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class Security
{
    /**
     * @param string[] $scopes
     */
    public function __construct(
        public ?string $name = null,
        public array $scopes = [],
    ) {
    }
}
