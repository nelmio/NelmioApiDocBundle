<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\OpenApiPhp;

use OpenApi\Contracts\AttributeTranslatorInterface;

/**
 * Lets `AttributeReader` read the attributes of a method without those of its parameters.
 *
 * Added last to the translators of the attribute factory: while enabled, what the translators before it
 * produce for a method parameter is dropped. The parameters are read on their own afterwards, so their
 * attributes do not have to nest into the method's (the bundle attaches them to the route's operations).
 *
 * @internal
 */
final class MethodLevelTranslator implements AttributeTranslatorInterface
{
    private bool $enabled = false;

    /**
     * Reads with parameter attributes dropped.
     *
     * @template T
     *
     * @param callable(): T $read
     *
     * @return T
     */
    public function withoutParameters(callable $read): mixed
    {
        $this->enabled = true;

        try {
            return $read();
        } finally {
            $this->enabled = false;
        }
    }

    public function reset(): void
    {
    }

    public function getAttributes(\ReflectionClass|\ReflectionMethod|\ReflectionProperty|\ReflectionParameter|\ReflectionClassConstant $reflector): array
    {
        return [];
    }

    public function translate(array $attributes, array $created, \ReflectionClass|\ReflectionMethod|\ReflectionProperty|\ReflectionParameter|\ReflectionClassConstant $reflector): array
    {
        if ($this->enabled && $reflector instanceof \ReflectionParameter) {
            return [];
        }

        return [...$attributes, ...$created];
    }
}
