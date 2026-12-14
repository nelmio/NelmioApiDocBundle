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

use OpenApi\Contracts\AttributeInterface;
use OpenApi\Utils\AttributeFactory;
use OpenApi\Utils\TypedList;

/**
 * Reads the swagger-php spec attributes (`OpenApi\Spec\*`) of controllers and models.
 *
 * Unlike the swagger-php assembler, it does not require the attributes of a method to form a
 * complete operation: the bundle attaches them to the operations of the route itself. It only uses
 * the public API of the swagger-php `AttributeFactory` (and a translator, see `MethodLevelTranslator`).
 *
 * @internal
 */
final class AttributeReader
{
    private readonly AttributeFactory $factory;

    private readonly MethodLevelTranslator $methodLevel;

    /**
     * The class of the deprecated swagger-php classic attributes and annotations, which the bundle does not read.
     *
     * @internal
     */
    public const CLASSIC_ANNOTATION = 'OpenApi\\Annotations\\AbstractAnnotation';

    public function __construct(?AttributeFactory $factory = null)
    {
        $this->factory = $factory ?? new AttributeFactory();
        $this->methodLevel = new MethodLevelTranslator();
        $this->factory->withTranslators(fn (TypedList $translators) => $translators->add($this->methodLevel));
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
     * The attributes of a method and of its parameters.
     *
     * @return list<AttributeInterface>
     */
    public function readMethod(\ReflectionMethod $method): array
    {
        $this->assertNoClassicAttributes($method);
        foreach ($method->getParameters() as $parameter) {
            $this->assertNoClassicAttributes($parameter);
        }
        $this->factory->resetTranslators();

        $attributes = $this->methodLevel->withoutParameters(fn (): array => $this->factory->fromReflector($method));
        foreach ($method->getParameters() as $parameter) {
            array_push($attributes, ...$this->factory->fromReflector($parameter));
        }

        return $attributes;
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
