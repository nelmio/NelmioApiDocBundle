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

use OpenApi\Compiler\OpenApi31Parser;
use OpenApi\Spec as OA;
use OpenApi\Specification;

/**
 * Reads OpenAPI arrays (the `documentation` configuration, API Platform output, ...) into spec attributes.
 *
 * It reads both OpenAPI 3.0 and 3.1 fragments: on top of what the 3.1 parser reads, it keeps the 3.0
 * `nullable` keyword of schemas.
 *
 * @internal
 */
final class ArrayParser extends OpenApi31Parser
{
    /**
     * @param array<string, mixed> $document
     */
    public function parse(array $document): Specification
    {
        // the version is the one the bundle compiles, not the one of the configuration
        unset($document['openapi']);

        return parent::parse($document);
    }

    /**
     * Reads an array into a new attribute of the given class.
     *
     * @template T of OA\AbstractAttribute
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $data
     *
     * @return T
     */
    public function parseAttribute(string $class, array $data): OA\AbstractAttribute
    {
        $pointer = '';

        $attribute = match (true) {
            is_a($class, OA\Schema::class, true) => $this->parseSchema($data, $pointer),
            is_a($class, OA\Operation::class, true) => $this->parseOperation($data, $pointer, null, null, 'get'),
            is_a($class, OA\Parameter::class, true) => $this->parseParameter($data, $pointer),
            is_a($class, OA\RequestBody::class, true) => $this->parseRequestBody($data, $pointer),
            is_a($class, OA\Response::class, true) => $this->parseResponse($data, $pointer),
            is_a($class, OA\MediaType::class, true) => $this->parseMediaType($data, $pointer, ''),
            is_a($class, OA\Header::class, true) => $this->parseHeader($data, $pointer),
            is_a($class, OA\Tag::class, true) => $this->parseTag($data, $pointer),
            is_a($class, OA\Info::class, true) => $this->parseInfo($data, $pointer),
            is_a($class, OA\Server::class, true) => $this->parseServer($data, $pointer),
            is_a($class, OA\ExternalDocumentation::class, true) => $this->parseExternalDocs($data, $pointer),
            is_a($class, OA\PathItem::class, true) => $this->parsePathItem($data, $pointer),
            is_a($class, OA\Security\Scheme::class, true) => $this->parseSecurityScheme($data, $pointer, ''),
            is_a($class, OA\Xml::class, true) => $this->parseXml($data, $pointer),
            is_a($class, OA\Discriminator::class, true) => $this->parseDiscriminator($data, $pointer),
            default => throw new \InvalidArgumentException(\sprintf('Merging an array into "%s" is not supported.', $class)),
        };

        // identity fields read from the array keys (method, media type, ...) are the target's business
        if ($attribute instanceof OA\Operation) {
            $attribute->method = null;
        } elseif ($attribute instanceof OA\MediaType) {
            $attribute->mediaType = null;
        } elseif ($attribute instanceof OA\Security\Scheme) {
            $attribute->component = null;
        }

        /** @var T $attribute */
        return $attribute;
    }

    protected function parseSchema(array $schema, string $pointer, array $identity = []): OA\Schema
    {
        $nullable = $schema['nullable'] ?? null;
        unset($schema['nullable']);

        $parsed = parent::parseSchema($schema, $pointer, $identity);
        if (\is_bool($nullable)) {
            $parsed->nullable = $nullable;
        }

        return $parsed;
    }
}
