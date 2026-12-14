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

use OpenApi\Augmenter\Types;
use OpenApi\Contracts\TypeResolverAwareInterface;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use OpenApi\Type\TypeResolver;
use OpenApi\Utils\PipeInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerInterface;

/**
 * Runs the swagger-php `Types` augmenter without inferring the type of the schemas the bundle generates.
 *
 * The schemas the describers generate keep the type they give them (none when they give none), as with
 * the classic pipeline; the schemas users declare with attributes (they have a reflector) get the type
 * swagger-php infers. Only the public API of `Types` is used.
 *
 * @implements PipeInterface<Specification>
 *
 * @internal
 */
final class KeepGeneratedSchemaTypes implements PipeInterface, LoggerAwareInterface, TypeResolverAwareInterface
{
    public function __construct(
        private readonly Types $types,
    ) {
    }

    public function __invoke(mixed $payload): mixed
    {
        \assert($payload instanceof Specification);

        /** @var \SplObjectStorage<OA\Schema, null> $untyped */
        $untyped = new \SplObjectStorage();
        $payload->getWalker()->eachSchema(static function (OA\Schema $schema) use ($untyped): void {
            if (null === $schema->type && null === $schema->getReflector()) {
                $untyped->offsetSet($schema);
            }
        });

        ($this->types)($payload);

        foreach ($untyped as $schema) {
            $schema->type = null;
        }

        return null;
    }

    public function group(): string|\BackedEnum
    {
        return $this->types->group();
    }

    public function setLogger(LoggerInterface $logger): void
    {
        $this->types->setLogger($logger);
    }

    public function setTypeResolver(TypeResolver $typeResolver): static
    {
        $this->types->setTypeResolver($typeResolver);

        return $this;
    }
}
