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

use Nelmio\ApiDocBundle\Attribute\Operation;
use OpenApi\Contracts\AttributeTranslatorInterface;
use OpenApi\Spec as OA;

/**
 * Gives the spec attributes of a route's controller method the operation of the route they describe.
 *
 * The route defines the operation: a method without an operation attribute gets one for the route's path
 * and HTTP methods, and what is declared on the method and its parameters nests into it the usual way.
 * An operation attribute describes the route it sits on: it takes the route's path when it declares none
 * and the route's methods when it declares no method (Nelmio's `#[Operation]` always takes them), and is
 * dropped when its path or method is not the route's.
 *
 * It runs before swagger-php's `OperationMethodsTranslator`, which splits an operation of several
 * methods into one per method. Outside `AttributeReader::readRouteMethod()` it changes nothing.
 * Adapted from the `RouteOperationTranslator` of nelmio/NelmioApiDocBundle#2849.
 *
 * @internal
 */
final class RouteOperationTranslator implements AttributeTranslatorInterface
{
    private ?string $path = null;

    /**
     * @var list<string>
     */
    private array $methods = [];

    /**
     * Reads with the given route as the target of the method's attributes.
     *
     * @template T
     *
     * @param list<string>  $methods the route's HTTP methods, lowercase
     * @param callable(): T $read
     *
     * @return T
     */
    public function forRoute(string $path, array $methods, callable $read): mixed
    {
        $this->path = $path;
        $this->methods = $methods;

        try {
            return $read();
        } finally {
            $this->path = null;
            $this->methods = [];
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
        $attributes = [...$attributes, ...$created];
        if (null === $this->path || !$reflector instanceof \ReflectionMethod) {
            return $attributes;
        }

        $explicit = false;
        foreach ($attributes as $i => $attribute) {
            if (!$attribute instanceof OA\Operation || null !== $attribute->webhook) {
                continue;
            }

            $attribute->path ??= $this->path;
            if ($attribute instanceof Operation) {
                $attribute->method = null;
                $attribute->methods = $this->methods;
            } elseif (null === $attribute->method && null === $attribute->methods) {
                $attribute->methods = $this->methods;
            }

            $methods = null !== $attribute->method ? [$attribute->method] : $attribute->methods;
            if ($attribute->path !== $this->path || [] === array_intersect($methods, $this->methods)) {
                unset($attributes[$i]);

                continue;
            }

            // only the route's methods
            if (null === $attribute->method) {
                $attribute->methods = array_values(array_intersect($methods, $this->methods));
            }

            $explicit = true;
        }

        if (!$explicit && [] !== $this->methods) {
            $operation = new OA\Operation(path: $this->path, methods: $this->methods);
            $operation->setReflector($reflector);
            $attributes[] = $operation;
        }

        return array_values($attributes);
    }
}
