<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\TypeDescriber;

use Nelmio\ApiDocBundle\Describer\ModelRegistryAwareInterface;
use Nelmio\ApiDocBundle\Describer\ModelRegistryAwareTrait;
use Nelmio\ApiDocBundle\Model\Model;
use OpenApi\Spec\Schema;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\ObjectType;

/**
 * @implements TypeDescriberInterface<ObjectType>
 *
 * @internal
 */
final class ClassDescriber implements TypeDescriberInterface, ModelRegistryAwareInterface
{
    use ModelRegistryAwareTrait;

    public function describe(Type $type, Schema $schema, array $context = []): void
    {
        // Ensure that the schema gets describe in oneOf for nullable objects
        if (true === $schema->nullable) {
            $schema->oneOf ??= [];
            $schema = $schema->oneOf[] = new Schema();
        }

        $schema->ref = $this->modelRegistry->register(
            new Model($type, serializationContext: $context)
        );
    }

    public function supports(Type $type, array $context = []): bool
    {
        return $type instanceof ObjectType;
    }
}
