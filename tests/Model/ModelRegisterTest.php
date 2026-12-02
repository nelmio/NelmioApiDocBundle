<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Model;

use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Model\ModelRegistry;
use Nelmio\ApiDocBundle\OpenApiPhp\ModelRegister;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use PHPUnit\Framework\TestCase;

class ModelRegisterTest extends TestCase
{
    private const REF = '#/components/schemas/stdClass';

    public function testModelsOfAListOfAttributesAreRegistered(): void
    {
        $first = new OA\Schema(ref: new Model(\stdClass::class));
        $second = new OA\Schema(oneOf: [new Model(\stdClass::class)]);

        $this->register()([$first, $second]);

        self::assertSame(self::REF, $first->ref);
        self::assertInstanceOf(OA\Schema::class, $second->oneOf[0]);
        self::assertSame(self::REF, $second->oneOf[0]->ref);
    }

    public function testAModelCannotBeTheRefOfAResponse(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Using #[Model] inside #['.OA\Response::class.'::$ref] is not allowed.');

        $this->register()(new OA\Response(response: 200, ref: new Model(\stdClass::class)));
    }

    public function testAModelAttachedToAResponseDescribesOneMediaTypePerConfiguredTypeAndOtherAttachablesAreKept(): void
    {
        $nested = new OA\Schema(ref: new Model(\stdClass::class));
        $response = new OA\Response(response: 200, description: 'OK', attachables: self::attachables(new Model(\stdClass::class), $nested));

        $this->register(['json', 'xml'])($response);

        self::assertSame(['application/json', 'application/xml'], array_map(static fn (OA\MediaType $mediaType): ?string => $mediaType->mediaType, array_values($response->content)));
        foreach ($response->content as $mediaType) {
            self::assertSame(self::REF, $mediaType->schema->ref);
        }
        self::assertSame([$nested], $response->attachables);
        self::assertSame(self::REF, $nested->ref);
    }

    public function testAModelAttachedToAResponseRequiresJsonOrXmlMediaTypes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("#[Model] attribute is not compatible with the media types 'yaml'.");

        $this->register(['yaml'])(new OA\Response(response: 200, attachables: self::attachables(new Model(\stdClass::class))));
    }

    public function testAModelAttachedToAParameterDescribesItsSchemaOrTheItemsOfAnArray(): void
    {
        $plain = new OA\Parameter(name: 'filter', in: 'query', attachables: self::attachables(new Model(\stdClass::class)));
        $array = new OA\Parameter(name: 'filters', in: 'query', schema: new OA\Schema(type: 'array'), attachables: self::attachables(new Model(\stdClass::class)));

        $this->register()([$plain, $array]);

        self::assertSame(self::REF, $plain->schema->ref);
        self::assertInstanceOf(OA\Schema::class, $array->schema->items);
        self::assertSame(self::REF, $array->schema->items->ref);
        self::assertNull($plain->attachables);
    }

    public function testAModelCannotBeAttachedToOtherAttributes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("#[Model] attribute can't be nested with an attribute of type @".OA\Schema::class.'.');

        $this->register()(new OA\Schema(attachables: self::attachables(new Model(\stdClass::class))));
    }

    public function testAModelAsTheSchemaOfANamedMediaTypeKeepsThatMediaType(): void
    {
        $response = new OA\Response(response: 200, content: [new OA\MediaType(mediaType: 'application/vnd.api+json', schema: new Model(\stdClass::class))]);

        $this->register(['json', 'xml'])($response);

        $content = array_values($response->content);
        self::assertCount(1, $content);
        self::assertSame('application/vnd.api+json', $content[0]->mediaType);
        self::assertSame(self::REF, $content[0]->schema->ref);
    }

    public function testAModelAsTheSchemaOfAnUnnamedMediaTypeRequiresJsonOrXmlMediaTypes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("#[Model] attribute is not compatible with the media types 'yaml'.");

        $this->register(['yaml'])(new OA\Response(response: 200, content: [new OA\MediaType(schema: new Model(\stdClass::class))]));
    }

    /**
     * #[Model] is accepted as an attachable, although it is not an OA\Attachable.
     *
     * @return list<OA\Attachable>
     */
    private static function attachables(object ...$attachables): array
    {
        return array_values($attachables);
    }

    /**
     * @param string[] $mediaTypes
     */
    private function register(array $mediaTypes = ['json']): ModelRegister
    {
        return new ModelRegister(new ModelRegistry([], new Specification()), $mediaTypes);
    }
}
