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
use Nelmio\ApiDocBundle\RouteDescriber\RouteDescriberTrait;
use Nelmio\ApiDocBundle\Util\ControllerReflector;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class SecurityDescriber implements DescriberInterface
{
    use RouteDescriberTrait;

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $securitySchemes;
    private RouteCollection $routeCollection;
    private ControllerReflector $controllerReflector;

    /**
     * @param array<string, array<string, mixed>> $securitySchemes
     */
    public function __construct(
        array $securitySchemes,
        RouteCollection $routeCollection,
        ControllerReflector $controllerReflector,
    ) {
        $this->securitySchemes = $securitySchemes;
        $this->routeCollection = $routeCollection;
        $this->controllerReflector = $controllerReflector;
    }

    public function describe(Specification $specification): void
    {
        if (!class_exists(IsGranted::class)) {
            return;
        }

        if ([] === $this->securitySchemes) {
            return;
        }

        foreach ($this->securitySchemes as $name => $securityScheme) {
            Util::merge(Util::getSecurityScheme($specification, $name), $securityScheme);
        }

        foreach ($this->routeCollection->all() as $route) {
            $this->describeRoute($specification, $route);
        }
    }

    private function describeRoute(Specification $specification, Route $route): void
    {
        $controller = $route->getDefault('_controller');
        if (null === $reflectionMethod = $this->controllerReflector->getReflectionMethod($controller)) {
            return;
        }

        $classReflector = null;
        try {
            if (\is_array($controller) && method_exists(...$controller)) {
                $classReflector = new \ReflectionClass($controller[0]);
            } elseif (\is_string($controller) && false !== $i = strpos($controller, '::')) {
                $classReflector = new \ReflectionClass(substr($controller, 0, $i));
            }
        } catch (\ReflectionException) {
            // Fallback
        }

        $attributes = array_map(
            static fn (\ReflectionAttribute $attribute): IsGranted => $attribute->newInstance(),
            array_merge($classReflector?->getAttributes(IsGranted::class) ?? [], $reflectionMethod->getAttributes(IsGranted::class)),
        );

        $scopes = array_map(
            static fn (IsGranted $attribute): string => $attribute->attribute,
            $attributes,
        );

        foreach ($this->getOperations($specification, $route) as $operation) {
            if (null !== $operation->security) {
                return;
            }

            $operation->security = [];
            foreach ($this->securitySchemes as $name => $securityScheme) {
                $operation->security[] = new OA\Security\Requirement(scheme: $name, scopes: array_values(array_unique($scopes)));
            }
        }
    }
}
