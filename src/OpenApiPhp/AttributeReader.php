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

use OpenApi\Assembler\OperationMethodsTranslator;
use OpenApi\Contracts\AttributeInterface;
use OpenApi\Utils\AttributeFactory;
use OpenApi\Utils\TypedList;

/**
 * Reads the swagger-php spec attributes (`OpenApi\Spec\*`) of controllers and models.
 *
 * The attributes of a controller method nest into the operation of its route, as with the swagger-php
 * assembler, except that the route provides the operation when the method declares none (see
 * `RouteOperationTranslator`). Only the public API of the swagger-php `AttributeFactory` is used.
 *
 * @internal
 */
final class AttributeReader
{
    private readonly AttributeFactory $factory;

    private readonly RouteOperationTranslator $routeOperation;

    /**
     * The class of the deprecated swagger-php classic attributes and annotations, which the bundle does not read.
     *
     * @internal
     */
    public const CLASSIC_ANNOTATION = 'OpenApi\\Annotations\\AbstractAnnotation';

    public function __construct(?AttributeFactory $factory = null)
    {
        $this->factory = $factory ?? new AttributeFactory();
        $this->routeOperation = new RouteOperationTranslator();
        $this->factory->withTranslators(function (TypedList $translators): void {
            // before the operations of several methods are split into one per method
            null !== $translators->get(OperationMethodsTranslator::class)
                ? $translators->insert($this->routeOperation, OperationMethodsTranslator::class)
                : $translators->add($this->routeOperation);
        });
    }

    /**
     * The attributes of a class, a property, a class constant or a method parameter.
     *
     * @param \ReflectionClass<object>|\ReflectionProperty|\ReflectionParameter|\ReflectionClassConstant $reflector
     *
     * @return list<AttributeInterface>
     */
    public function read(\ReflectionClass|\ReflectionProperty|\ReflectionParameter|\ReflectionClassConstant $reflector): array
    {
        $this->assertNoClassicAttributes($reflector);
        $this->factory->resetTranslators();

        return $this->factory->fromReflector($reflector);
    }

    /**
     * The attributes of a method itself (a model's virtual property, for instance), with their nesting resolved.
     *
     * @return list<AttributeInterface>
     */
    public function readMethod(\ReflectionMethod $method): array
    {
        $this->assertNoClassicAttributes($method);
        $this->factory->resetTranslators();

        return $this->factory->fromReflector($method);
    }

    /**
     * The attributes of a route's controller method and of its parameters.
     *
     * They nest into the operation of the route, the one declared on the method or one added for the route
     * (see `RouteOperationTranslator`): the result holds that operation, split per HTTP method, and the
     * attributes that do not nest into an operation.
     *
     * @param list<string> $methods the route's HTTP methods, lowercase
     *
     * @return list<AttributeInterface>
     */
    public function readRouteMethod(\ReflectionMethod $method, string $path, array $methods): array
    {
        $this->assertNoClassicAttributes($method);
        foreach ($method->getParameters() as $parameter) {
            $this->assertNoClassicAttributes($parameter);
        }
        $this->factory->resetTranslators();

        return $this->routeOperation->forRoute($path, $methods, fn (): array => $this->factory->fromReflector($method));
    }

    /**
     * Classic attributes are not read anymore: fail loudly instead of silently losing documentation.
     *
     * @param \ReflectionClass<object>|\ReflectionMethod|\ReflectionProperty|\ReflectionParameter|\ReflectionClassConstant $reflector
     */
    private function assertNoClassicAttributes(\ReflectionClass|\ReflectionMethod|\ReflectionProperty|\ReflectionParameter|\ReflectionClassConstant $reflector): void
    {
        foreach ($reflector->getAttributes() as $attribute) {
            if (!is_a($attribute->getName(), self::CLASSIC_ANNOTATION, true)) {
                continue;
            }

            throw new \LogicException(\sprintf('The swagger-php classic attribute "%s" is used on %s; it is not supported anymore. Migrate to the spec attributes ("OpenApi\\Spec\\*"), for instance with the rector set "vendor/zircote/swagger-php/rector/set/classic-to-spec.php".', $attribute->getName(), self::describe($reflector)));
        }
    }

    /**
     * @param \ReflectionClass<object>|\ReflectionMethod|\ReflectionProperty|\ReflectionParameter|\ReflectionClassConstant $reflector
     */
    private static function describe(\ReflectionClass|\ReflectionMethod|\ReflectionProperty|\ReflectionParameter|\ReflectionClassConstant $reflector): string
    {
        return match (true) {
            $reflector instanceof \ReflectionClass => \sprintf('"%s"', $reflector->getName()),
            $reflector instanceof \ReflectionParameter => \sprintf('the parameter "$%s" of "%s::%s()"', $reflector->getName(), $reflector->getDeclaringClass()?->getName(), $reflector->getDeclaringFunction()->getName()),
            $reflector instanceof \ReflectionMethod => \sprintf('"%s::%s()"', $reflector->getDeclaringClass()->getName(), $reflector->getName()),
            default => \sprintf('"%s::%s"', $reflector->getDeclaringClass()->getName(), $reflector->getName()),
        };
    }
}
