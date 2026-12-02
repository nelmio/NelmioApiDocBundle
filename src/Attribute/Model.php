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

use OpenApi\Spec\Schema\Ref;

/**
 * A reference to the schema the bundle generates for a PHP class.
 *
 * It is a schema reference, so it goes wherever a schema goes:
 *
 * ```php
 * #[OA\Response(response: 200, content: new Model(type: User::class, groups: ['read']))]
 * #[OA\Property(property: 'author', schema: new Model(type: User::class))]
 * #[OA\Parameter(name: 'filter', in: 'query', schema: new Model(type: Filter::class))]
 * new OA\Schema(type: 'array', items: new Model(type: User::class))
 * ```
 *
 * The bundle replaces it with a `$ref` to the registered component before the document is built.
 */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::TARGET_PROPERTY | \Attribute::TARGET_PARAMETER | \Attribute::IS_REPEATABLE)]
final class Model extends Ref
{
    /**
     * @param string[]|null         $groups
     * @param mixed[]               $options
     * @param array<string, mixed>  $serializationContext
     * @param non-empty-string|null $name                 An optional custom name for the generated schema
     */
    public function __construct(
        string $type,
        public ?array $groups = null,
        public array $options = [],
        public array $serializationContext = [],
        public readonly ?string $name = null,
    ) {
        parent::__construct(ref: $type);
    }

    /**
     * The class (or type) the referenced schema describes.
     */
    public function getType(): string
    {
        \assert(\is_string($this->ref));

        return $this->ref;
    }
}
