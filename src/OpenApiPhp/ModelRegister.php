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

use Nelmio\ApiDocBundle\Attribute\Model as ModelAnnotation;
use Nelmio\ApiDocBundle\Model\Model;
use Nelmio\ApiDocBundle\Model\ModelRegistry;
use Nelmio\ApiDocBundle\Util\LegacyTypeConverter;
use OpenApi\Contracts\AttributeInterface;
use OpenApi\Spec as OA;
use OpenApi\Specification;

/**
 * Replaces every #[Model] of a specification by a reference to the schema registered for it.
 *
 * @internal
 */
final class ModelRegister
{
    private const MEDIA_TYPES = [
        'json' => 'application/json',
        'xml' => 'application/xml',
    ];

    private ModelRegistry $modelRegistry;

    /** @var string[] */
    private array $mediaTypes;

    /**
     * @param string[] $mediaTypes
     */
    public function __construct(ModelRegistry $modelRegistry, array $mediaTypes)
    {
        $this->modelRegistry = $modelRegistry;
        $this->mediaTypes = $mediaTypes;
    }

    /**
     * @param Specification|AttributeInterface|iterable<AttributeInterface> $subject
     * @param string[]|null                                                 $parentGroups
     */
    public function __invoke(Specification|AttributeInterface|iterable $subject, ?array $parentGroups = null): void
    {
        if ($subject instanceof Specification) {
            foreach (['operations', 'pathItems', 'schemas', 'responses', 'parameters', 'requestBodies', 'headers', 'callbacks', 'mediaTypes'] as $bucket) {
                $this->walkList($subject->{$bucket}, $parentGroups);
            }

            return;
        }

        if ($subject instanceof AttributeInterface) {
            $this->walk($subject, $parentGroups);

            return;
        }

        foreach ($subject as $attribute) {
            $this->walk($attribute, $parentGroups);
        }
    }

    /**
     * @param string[]|null $parentGroups
     */
    public function register(ModelAnnotation $model, ?array $parentGroups = null): string
    {
        return $this->modelRegistry->register(new Model(
            LegacyTypeConverter::createType($model->getType()),
            $this->getGroups($model, $parentGroups),
            $model->options,
            $model->serializationContext,
            $model->name,
        ));
    }

    /**
     * @param string[]|null $parentGroups
     */
    private function walk(AttributeInterface $attribute, ?array $parentGroups): void
    {
        foreach (self::publicFields($attribute) as $field => $value) {
            if ($value instanceof ModelAnnotation) {
                if ('ref' === $field) {
                    if ($attribute instanceof OA\Response || $attribute instanceof OA\RequestBody) {
                        throw new \InvalidArgumentException(\sprintf('Using #[Model] inside #[%s::$ref] is not allowed. You should use ::$ref with #[Schema] (or ::$schema with #[Property], #[Parameter], #[MediaType]), but within #[Response] or #[RequestBody] you should use ::$content: `#[Response(..., content: new Model())]`.', $attribute::class));
                    }

                    self::setField($attribute, $field, $this->register($value, $parentGroups));

                    continue;
                }

                if ($attribute instanceof OA\MediaType && 'schema' === $field) {
                    // handled by the holder of the media type
                    continue;
                }

                $attribute->{$field} = new OA\Schema(ref: $this->register($value, $parentGroups));

                continue;
            }

            if ($value instanceof AttributeInterface) {
                $this->walk($value, $parentGroups);

                continue;
            }

            if ('attachables' === $field && \is_array($value)) {
                self::setField($attribute, $field, $this->attachModels($attribute, $value, $parentGroups));

                continue;
            }

            if (\is_array($value)) {
                if ('content' === $field && ($attribute instanceof OA\Response || $attribute instanceof OA\RequestBody || $attribute instanceof OA\Parameter || $attribute instanceof OA\Header)) {
                    $attribute->content = $this->expandContent($value, $parentGroups);
                }

                $attribute->{$field} = $this->walkArray($attribute->{$field}, $parentGroups);
            }
        }
    }

    /**
     * @param list<mixed>   $list
     * @param string[]|null $parentGroups
     */
    private function walkList(array $list, ?array $parentGroups): void
    {
        foreach ($list as $item) {
            if ($item instanceof AttributeInterface) {
                $this->walk($item, $parentGroups);
            }
        }
    }

    /**
     * @param array<mixed>  $values
     * @param string[]|null $parentGroups
     *
     * @return array<mixed>
     */
    private function walkArray(array $values, ?array $parentGroups): array
    {
        foreach ($values as $key => $value) {
            if ($value instanceof ModelAnnotation) {
                $values[$key] = new OA\Schema(ref: $this->register($value, $parentGroups));
            } elseif ($value instanceof AttributeInterface) {
                $this->walk($value, $parentGroups);
            }
        }

        return $values;
    }

    /**
     * A #[Model] given as an attachable of a response, a request body or a parameter describes its content.
     *
     * @param array<mixed>  $attachables
     * @param string[]|null $parentGroups
     *
     * @return list<mixed>|null
     */
    private function attachModels(AttributeInterface $attribute, array $attachables, ?array $parentGroups): ?array
    {
        $remaining = [];
        foreach ($attachables as $attachable) {
            if (!$attachable instanceof ModelAnnotation) {
                $remaining[] = $attachable;

                continue;
            }

            $ref = $this->register($attachable, $parentGroups);

            if ($attribute instanceof OA\Response || $attribute instanceof OA\RequestBody) {
                foreach ($this->mediaTypes as $type) {
                    if (!isset(self::MEDIA_TYPES[$type])) {
                        throw new \InvalidArgumentException(\sprintf("#[Model] attribute is not compatible with the media types '%s'. It must be one of 'json' or 'xml'.", implode(',', $this->mediaTypes)));
                    }

                    $mediaType = Util::getMediaType($attribute, self::MEDIA_TYPES[$type]);
                    $mediaType->schema ??= new OA\Schema();
                    Util::modifyAnnotationValue($mediaType->schema, 'ref', $ref);
                }

                continue;
            }

            if (!$attribute instanceof OA\Parameter) {
                throw new \InvalidArgumentException(\sprintf("#[Model] attribute can't be nested with an attribute of type @%s.", $attribute::class));
            }

            if ($attribute->schema instanceof OA\Schema && 'array' === $attribute->schema->type) {
                $attribute->schema->items = new OA\Schema(ref: $ref);
            } else {
                $attribute->schema ??= new OA\Schema();
                Util::modifyAnnotationValue($attribute->schema, 'ref', $ref);
            }
        }

        // walk what remains (and what was just added)
        foreach ($remaining as $attachable) {
            if ($attachable instanceof AttributeInterface) {
                $this->walk($attachable, $parentGroups);
            }
        }

        return [] === $remaining ? null : $remaining;
    }

    /**
     * A #[Model] given as the content of a response or a request body stands for one media type per
     * configured media type.
     *
     * @param array<mixed>  $content
     * @param string[]|null $parentGroups
     *
     * @return list<mixed>
     */
    private function expandContent(array $content, ?array $parentGroups): array
    {
        $expanded = [];
        foreach ($content as $mediaType) {
            if (!$mediaType instanceof OA\MediaType || !$mediaType->schema instanceof ModelAnnotation) {
                $expanded[] = $mediaType;

                continue;
            }

            $ref = $this->register($mediaType->schema, $parentGroups);

            if (null !== $mediaType->mediaType) {
                $mediaType->schema = new OA\Schema(ref: $ref);
                $expanded[] = $mediaType;

                continue;
            }

            foreach ($this->mediaTypes as $type) {
                if (!isset(self::MEDIA_TYPES[$type])) {
                    throw new \InvalidArgumentException(\sprintf("#[Model] attribute is not compatible with the media types '%s'. It must be one of 'json' or 'xml'.", implode(',', $this->mediaTypes)));
                }

                $copy = clone $mediaType;
                $copy->mediaType = self::MEDIA_TYPES[$type];
                $copy->schema = new OA\Schema(ref: $ref);
                $expanded[] = $copy;
            }
        }

        return $expanded;
    }

    /**
     * @param string[]|null $parentGroups
     *
     * @return string[]|null
     */
    private function getGroups(ModelAnnotation $model, ?array $parentGroups = null): ?array
    {
        if (null === $model->groups) {
            return $parentGroups;
        }

        return array_merge($parentGroups ?? [], $model->groups);
    }

    private static function setField(AttributeInterface $attribute, string $field, mixed $value): void
    {
        $attribute->{$field} = $value;
    }

    /**
     * @return array<string, mixed>
     */
    private static function publicFields(object $object): array
    {
        static $reader = null;
        $reader ??= \Closure::bind(static fn (object $object): array => get_object_vars($object), null, null);

        return $reader($object);
    }
}
