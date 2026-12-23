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

use Nelmio\ApiDocBundle\Attribute\Operation;
use Nelmio\ApiDocBundle\Attribute\Security;
use Nelmio\ApiDocBundle\OpenApiPhp\AttributeReader;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use Nelmio\ApiDocBundle\RouteDescriber\RouteDescriberTrait;
use Nelmio\ApiDocBundle\Util\ControllerReflector;
use OpenApi\Contracts\AttributeInterface;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

final class OpenApiPhpDescriber
{
    use RouteDescriberTrait;

    public function __construct(
        private readonly RouteCollection $routeCollection,
        private readonly ControllerReflector $controllerReflector,
        private readonly OperationIdGeneration $operationIdGeneration = OperationIdGeneration::ALWAYS_PREPEND,
    ) {
    }

    public function describe(Specification $specification): void
    {
        $reader = new AttributeReader();
        $classAnnotations = [];
        $addedComponents = [];

        foreach ($this->getRoutesToParse() as $routeName => $route) {
            $controller = $route->getDefault('_controller');
            $reflectedMethod = $this->controllerReflector->getReflectionMethod($controller);
            if (null === $reflectedMethod) {
                continue;
            }

            $path = $this->normalizePath($route->getPath());
            $supportedHttpMethods = $this->getSupportedHttpMethods($route);

            $classReflector = $reflectedMethod->getDeclaringClass();
            try {
                if (\is_array($controller) && method_exists(...$controller)) {
                    $classReflector = new \ReflectionClass($controller[0]);
                } elseif (\is_string($controller) && false !== $i = strpos($controller, '::')) {
                    $classReflector = new \ReflectionClass(substr($controller, 0, $i));
                }
            } catch (\ReflectionException) {
                // Fallback to the declaring class if the controller class does not exist
            }

            $classAnnotations[$classReflector->getName()] ??= [
                ...$reader->read($classReflector),
                ...$this->getNelmioAttributes($classReflector),
            ];

            $annotations = [
                ...$reader->readRouteMethod($reflectedMethod, $path, $supportedHttpMethods),
                ...$this->getNelmioAttributes($reflectedMethod),
            ];

            $implicitAnnotations = [];
            $tags = [];

            foreach (array_merge($annotations, $classAnnotations[$classReflector->getName()]) as $annotation) {
                if ($annotation instanceof OA\Operation) {
                    if (null !== $annotation->path && $path !== $annotation->path) {
                        continue;
                    }

                    $this->nameParameters($annotation);

                    foreach ($this->getOperationMethods($annotation, $supportedHttpMethods) as $httpMethod) {
                        $operation = Util::getOperation($specification, $path, $httpMethod);
                        Util::mergeAttribute($operation, $this->withoutIdentity($annotation));
                    }

                    continue;
                }

                if ($annotation instanceof OA\Components) {
                    // reusable components declared next to the controller
                    if (!\in_array($annotation, $addedComponents, true)) {
                        $addedComponents[] = $annotation;
                        $specification->add($annotation);
                    }

                    continue;
                }

                if ($annotation instanceof Security) {
                    foreach ($supportedHttpMethods as $httpMethod) {
                        $operation = Util::getOperation($specification, $path, $httpMethod);

                        $operation->security ??= [];

                        if (null === $annotation->name) {
                            $operation->security = [];

                            continue;
                        }

                        $operation->security[] = new OA\Security\Requirement(scheme: $annotation->name, scopes: $annotation->scopes);
                    }

                    continue;
                }

                if ($annotation instanceof OA\Tag) {
                    if (null === $annotation->name) {
                        throw new \InvalidArgumentException(\sprintf('The #[Tag] attribute of "%s::%s()" requires a name.', $reflectedMethod->getDeclaringClass()->name, $reflectedMethod->name));
                    }

                    $tags[] = $annotation->name;

                    Util::mergeAttribute(Util::getTag($specification, $annotation->name), $annotation);

                    continue;
                }

                if ($annotation instanceof OA\Parameter && null === $annotation->name && null === $annotation->ref && $annotation->getReflector() instanceof \ReflectionParameter) {
                    $annotation->name = $annotation->getReflector()->getName();
                }

                if (
                    !$annotation instanceof OA\Response
                    && !$annotation instanceof OA\RequestBody
                    && !$annotation instanceof OA\Parameter
                    && !$annotation instanceof OA\ExternalDocumentation
                ) {
                    throw new \LogicException(\sprintf('Using the annotation "%s" as a root annotation in "%s::%s()" is not allowed.', $annotation::class, $reflectedMethod->getDeclaringClass()->name, $reflectedMethod->name));
                }

                $implicitAnnotations[] = $annotation;
            }

            foreach ($supportedHttpMethods as $httpMethod) {
                $operation = Util::getOperation($specification, $path, $httpMethod);
                foreach ($implicitAnnotations as $annotation) {
                    $this->mergeIntoOperation($operation, $annotation);
                }
                if ([] !== $tags) {
                    $operation->tags = array_values(array_unique([...$operation->tags ?? [], ...$tags]));
                }

                if (null === $operation->operationId) {
                    $operation->operationId = match ($this->operationIdGeneration) {
                        OperationIdGeneration::ALWAYS_PREPEND => $httpMethod.'_'.$routeName,
                        OperationIdGeneration::CONDITIONALLY_PREPEND => str_starts_with($routeName, $httpMethod) ? $routeName : $httpMethod.'_'.$routeName,
                        OperationIdGeneration::NO_PREPEND => $routeName,
                    };
                }
            }
        }
    }

    private function getRoutesToParse(): \Generator
    {
        yield from $this->routeCollection->all();
    }

    /**
     * @return string[]
     */
    private function getSupportedHttpMethods(Route $route): array
    {
        $allMethods = Util::OPERATIONS;
        $methods = array_map('strtolower', $route->getMethods());

        // an empty array means that any method is allowed
        if ([] === $methods) {
            return $allMethods;
        }

        return array_intersect($methods, $allMethods);
    }

    /**
     * The HTTP methods of the route an operation attribute describes.
     *
     * Nelmio's #[Operation], or an operation naming no method, describes all of them.
     *
     * @param string[] $supportedHttpMethods
     *
     * @return string[]
     */
    private function getOperationMethods(OA\Operation $operation, array $supportedHttpMethods): array
    {
        if ($operation instanceof Operation) {
            return $supportedHttpMethods;
        }

        $methods = null !== $operation->method ? [$operation->method] : ($operation->methods ?? $supportedHttpMethods);

        return array_values(array_intersect($methods, $supportedHttpMethods));
    }

    /**
     * A copy of an operation attribute without what identifies it (the operation of the route is the target).
     */
    private function withoutIdentity(OA\Operation $operation): OA\Operation
    {
        $copy = new OA\Operation();
        Util::mergeAttribute($copy, $operation);
        $copy->path = null;
        $copy->method = null;
        $copy->methods = null;

        return $copy;
    }

    /**
     * Names the parameters declared on a method parameter after it, when they have no name.
     */
    private function nameParameters(OA\Operation $operation): void
    {
        foreach ($operation->parameters ?? [] as $parameter) {
            if (null === $parameter->name && null === $parameter->ref && $parameter->getReflector() instanceof \ReflectionParameter) {
                $parameter->name = $parameter->getReflector()->getName();
            }
        }
    }

    private function mergeIntoOperation(OA\Operation $operation, AttributeInterface $annotation): void
    {
        match (true) {
            $annotation instanceof OA\Response => $operation->responses = Util::mergeList($operation->responses ?? [], [$annotation]),
            $annotation instanceof OA\Parameter => $operation->parameters = Util::mergeList($operation->parameters ?? [], [$annotation]),
            $annotation instanceof OA\RequestBody => null === $operation->requestBody
                ? $operation->requestBody = $annotation
                : Util::mergeAttribute($operation->requestBody, $annotation),
            $annotation instanceof OA\ExternalDocumentation => null === $operation->externalDocs
                ? $operation->externalDocs = $annotation
                : Util::mergeAttribute($operation->externalDocs, $annotation),
            default => null,
        };
    }

    /**
     * Nelmio's own attributes (they are not swagger-php attributes).
     *
     * @param \ReflectionClass<object>|\ReflectionMethod $reflection
     *
     * @return list<Security>
     */
    private function getNelmioAttributes(\ReflectionClass|\ReflectionMethod $reflection): array
    {
        return array_map(
            static fn (\ReflectionAttribute $attribute): Security => $attribute->newInstance(),
            $reflection->getAttributes(Security::class, \ReflectionAttribute::IS_INSTANCEOF),
        );
    }
}
