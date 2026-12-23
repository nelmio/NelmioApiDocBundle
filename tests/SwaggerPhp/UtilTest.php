<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\SwaggerPhp;

use Nelmio\ApiDocBundle\OpenApiBuilder;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use Nelmio\ApiDocBundle\Tests\DescribesSpecification;
use OpenApi\Augmenter;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use OpenApi\Undefined;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Util::class)]
class UtilTest extends TestCase
{
    public function testIsDefault(): void
    {
        self::assertTrue(Util::isDefault(null));
        self::assertTrue(Util::isDefault(Undefined::UNDEFINED));
        self::assertFalse(Util::isDefault(''));
        self::assertFalse(Util::isDefault(0));
        self::assertFalse(Util::isDefault(false));
        self::assertFalse(Util::isDefault([]));
    }

    public function testGetOperationParameterReturnsExisting(): void
    {
        $name = 'operation name';
        $in = 'operation in';

        $parameter = new OA\Parameter(name: $name, in: $in);
        $operation = new OA\Operation(parameters: [
            new OA\Parameter(),
            new OA\Parameter(name: 'foo'),
            new OA\Parameter(in: 'bar'),
            new OA\Parameter(name: $name, in: 'bar'),
            new OA\Parameter(name: 'foo', in: $in),
            $parameter,
        ]);

        self::assertSame($parameter, Util::getOperationParameter($operation, $name, $in));
        self::assertCount(6, $operation->parameters);
    }

    public function testGetOperationParameterCreatesWithNameAndIn(): void
    {
        $name = 'operation name';
        $in = 'operation in';

        $operation = new OA\Operation(parameters: [
            new OA\Parameter(),
            new OA\Parameter(name: 'foo'),
            new OA\Parameter(in: 'bar'),
            new OA\Parameter(name: $name, in: 'bar'),
            new OA\Parameter(name: 'foo', in: $in),
        ]);

        $actual = Util::getOperationParameter($operation, $name, $in);
        self::assertSame($name, $actual->name);
        self::assertSame($in, $actual->in);
        self::assertCount(6, $operation->parameters);
        self::assertSame($actual, $operation->parameters[5]);
    }

    public function testGetOperationParameterCreatesParametersList(): void
    {
        $operation = new OA\Operation();

        $actual = Util::getOperationParameter($operation, 'foo', 'query');

        self::assertSame([$actual], $operation->parameters);
    }

    public function testGetOperationReturnsExisting(): void
    {
        $specification = new Specification();
        $specification->operations[] = new OA\Operation(path: '/other', method: 'get');
        $specification->operations[] = $get = new OA\Operation(path: '/testing/get/path', method: 'get');
        $specification->operations[] = new OA\Operation(path: '/testing/get/path', method: 'post');

        self::assertSame($get, Util::getOperation($specification, '/testing/get/path', 'get'));
        self::assertSame($get, Util::getOperation($specification, '/testing/get/path', 'GET'));
        self::assertCount(3, $specification->operations);
    }

    public function testGetOperationCreatesWithPathAndMethod(): void
    {
        $specification = new Specification();

        $get = Util::getOperation($specification, '/testing/get/path', 'GET');

        self::assertSame('/testing/get/path', $get->path);
        self::assertSame('get', $get->method);
        self::assertSame([$get], $specification->operations);
    }

    public function testGetOperations(): void
    {
        $specification = new Specification();
        $specification->operations[] = $get = new OA\Operation(path: '/foo', method: 'get');
        $specification->operations[] = new OA\Operation(path: '/bar', method: 'get');
        $specification->operations[] = $post = new OA\Operation(path: '/foo', method: 'post');

        self::assertSame([$get, $post], Util::getOperations($specification, '/foo'));
        self::assertSame([], Util::getOperations($specification, '/baz'));
    }

    public function testGetPathItem(): void
    {
        $specification = new Specification();

        $pathItem = Util::getPathItem($specification, '/foo');
        self::assertSame('/foo', $pathItem->path);
        self::assertSame([$pathItem], $specification->pathItems);

        self::assertSame($pathItem, Util::getPathItem($specification, '/foo'));
        self::assertNotSame($pathItem, Util::getPathItem($specification, '/bar'));
        self::assertCount(2, $specification->pathItems);
    }

    public function testGetTag(): void
    {
        $specification = new Specification();
        self::assertSame([], $specification->tags);

        $tag = Util::getTag($specification, 'foo');
        self::assertSame('foo', $tag->name);
        self::assertNull($tag->description);
        self::assertNull($tag->externalDocs);
        self::assertSame([$tag], $specification->tags);

        $specification->tags[] = new OA\Tag(name: 'bar', description: 'baz');
        $tag = Util::getTag($specification, 'bar');
        self::assertSame('bar', $tag->name);
        self::assertSame('baz', $tag->description);
        self::assertCount(2, $specification->tags);
    }

    public function testGetSchemaCreatesComponentSchema(): void
    {
        $specification = new Specification();
        self::assertFalse(Util::hasSchema($specification, 'Model'));

        $schema = Util::getSchema($specification, 'Model');

        self::assertSame('Model', $schema->component);
        self::assertSame([$schema], $specification->schemas);
        self::assertTrue(Util::hasSchema($specification, 'Model'));
    }

    public function testGetSchemaReturnsExisting(): void
    {
        $specification = new Specification();
        $specification->schemas[] = new OA\Schema(component: 'Other');
        $specification->schemas[] = $schema = new OA\Schema(title: 'existing', component: 'Model');

        self::assertSame($schema, Util::getSchema($specification, 'Model'));
        self::assertCount(2, $specification->schemas);
    }

    public function testGetSecurityScheme(): void
    {
        $specification = new Specification();

        $scheme = Util::getSecurityScheme($specification, 'bearer');
        self::assertSame('bearer', $scheme->component);
        self::assertSame([$scheme], $specification->securitySchemes);

        self::assertSame($scheme, Util::getSecurityScheme($specification, 'bearer'));
        self::assertNotSame($scheme, Util::getSecurityScheme($specification, 'basic'));
        self::assertCount(2, $specification->securitySchemes);
    }

    public function testGetProperty(): void
    {
        $schema = new OA\Schema();

        $property = Util::getProperty($schema, 'foo');
        self::assertSame('foo', $property->property);
        self::assertInstanceOf(OA\Schema::class, $property->schema);
        self::assertSame([$property], $schema->properties);

        self::assertSame($property, Util::getProperty($schema, 'foo'));
        self::assertNotSame($property, Util::getProperty($schema, 'bar'));
        self::assertCount(2, $schema->properties);
    }

    public function testGetPropertySchema(): void
    {
        $existing = new OA\Schema(type: 'string');
        $schema = new OA\Schema(properties: [
            new OA\Property(property: 'foo', schema: $existing),
            $withoutSchema = new OA\Property(property: 'bar'),
        ]);

        self::assertSame($existing, Util::getPropertySchema($schema, 'foo'));

        $barSchema = Util::getPropertySchema($schema, 'bar');
        self::assertSame($barSchema, $withoutSchema->schema);

        $bazSchema = Util::getPropertySchema($schema, 'baz');
        self::assertSame($bazSchema, Util::getProperty($schema, 'baz')->schema);
        self::assertCount(3, $schema->properties);
    }

    public function testGetSchemaPropertyNameReturnsNullWhenPropertiesUndefined(): void
    {
        $schema = new OA\Schema();

        self::assertNull(Util::getSchemaPropertyName($schema, new OA\Schema()));
    }

    public function testGetSchemaPropertyNameReturnsNameWhenPropertyMatches(): void
    {
        $propertySchema = new OA\Schema();
        $schema = new OA\Schema(properties: [
            new OA\Property(property: 'other', schema: new OA\Schema()),
            new OA\Property(property: 'fieldName', schema: $propertySchema),
        ]);

        self::assertSame('fieldName', Util::getSchemaPropertyName($schema, $propertySchema));
    }

    public function testGetSchemaPropertyNameReturnsNullWhenPropertyMemberUndefined(): void
    {
        $propertySchema = new OA\Schema();
        $schema = new OA\Schema(properties: [new OA\Property(schema: $propertySchema)]);

        self::assertNull(Util::getSchemaPropertyName($schema, $propertySchema));
    }

    public function testGetSchemaPropertyNameReturnsNullWhenPropertyNotInList(): void
    {
        $schema = new OA\Schema(properties: [new OA\Property(property: 'a', schema: new OA\Schema())]);

        // an equal schema which is not the one of the property
        self::assertNull(Util::getSchemaPropertyName($schema, new OA\Schema()));
    }

    public function testGetResponse(): void
    {
        $operation = new OA\Operation();

        $response = Util::getResponse($operation, 200);
        self::assertSame(200, $response->response);
        self::assertSame([$response], $operation->responses);

        // codes are compared as strings
        self::assertSame($response, Util::getResponse($operation, '200'));
        self::assertNotSame($response, Util::getResponse($operation, 'default'));
        self::assertCount(2, $operation->responses);
    }

    public function testGetRequestBody(): void
    {
        $operation = new OA\Operation();

        $requestBody = Util::getRequestBody($operation);

        self::assertSame($requestBody, $operation->requestBody);
        self::assertSame($requestBody, Util::getRequestBody($operation));
    }

    public function testGetMediaType(): void
    {
        $response = new OA\Response(response: 200);

        $json = Util::getMediaType($response, 'application/json');
        self::assertSame('application/json', $json->mediaType);
        self::assertSame([$json], $response->content);

        self::assertSame($json, Util::getMediaType($response, 'application/json'));
        self::assertNotSame($json, Util::getMediaType($response, 'application/xml'));
        self::assertCount(2, $response->content);
    }

    public function testModifyAnnotationValueSetsWhenStillDefault(): void
    {
        // `description` defaults to Undefined::UNDEFINED
        $parameter = new OA\Parameter();
        Util::modifyAnnotationValue($parameter, 'description', 'Documented');
        self::assertSame('Documented', $parameter->description);

        // `required` defaults to null
        Util::modifyAnnotationValue($parameter, 'required', true);
        self::assertTrue($parameter->required);
    }

    public function testModifyAnnotationValueDoesNothingWhenAlreadySet(): void
    {
        $parameter = new OA\Parameter(description: 'Original', required: false);
        Util::modifyAnnotationValue($parameter, 'description', 'Ignored');
        Util::modifyAnnotationValue($parameter, 'required', true);

        self::assertSame('Original', $parameter->description);
        self::assertFalse($parameter->required);
    }

    public function testFingerprint(): void
    {
        $schema = new OA\Schema(type: 'object', properties: [new OA\Property(property: 'foo', schema: new OA\Schema(type: 'string'))]);
        $same = new OA\Schema(type: 'object', properties: [new OA\Property(property: 'foo', schema: new OA\Schema(type: 'string'))]);
        $different = new OA\Schema(type: 'object', properties: [new OA\Property(property: 'foo', schema: new OA\Schema(type: 'integer'))]);

        self::assertSame(Util::fingerprint($schema), Util::fingerprint($same));
        self::assertNotSame(Util::fingerprint($schema), Util::fingerprint($different));

        // the class is part of the fingerprint
        self::assertNotSame(Util::fingerprint(new OA\Tag(description: 'foo')), Util::fingerprint(new OA\Info(description: 'foo')));
    }

    public function testMergeWithEmptyArray(): void
    {
        $specification = new Specification();
        $specification->info = new OA\Info(title: 'title', version: '1.0');
        $expected = self::build($specification);

        Util::mergeDocument($specification, [], false);
        self::assertSame($expected, self::build($specification));

        Util::mergeDocument($specification, [], true);
        self::assertSame($expected, self::build($specification));

        $info = $specification->info;
        $fingerprint = Util::fingerprint($info);
        Util::merge($info, [], false);
        Util::merge($info, [], true);
        self::assertSame($fingerprint, Util::fingerprint($info));
    }

    /**
     * @param \Closure(): Specification                                                       $setup
     * @param array<mixed>|\ArrayObject<array-key, mixed>|\Closure(Specification, bool): void $merge
     * @param array<mixed>                                                                    $assert
     */
    #[DataProvider('provideMergeData')]
    public function testMerge(\Closure $setup, array|\ArrayObject|\Closure $merge, bool $overwrite, array $assert): void
    {
        $specification = $setup();

        if ($merge instanceof \Closure) {
            $merge($specification, $overwrite);
        } else {
            Util::mergeDocument($specification, $merge, $overwrite);
        }

        self::assertEquals($assert, self::build($specification));
    }

    public static function provideMergeData(): \Generator
    {
        $no = 'do not overwrite';
        $yes = 'do overwrite';

        $requiredInfo = ['title' => '', 'version' => ''];

        $setupDefaults = static function (): Specification {
            $specification = new Specification();
            $specification->info = new OA\Info(title: '', version: '');

            return $specification;
        };
        // the spec compiler does not output an empty `paths` when there is no operation (the classic model did)
        $assertDefaults = [
            'info' => $requiredInfo,
            'openapi' => '3.0.0',
            'paths' => [],
        ];

        foreach ([false, true] as $overwrite) {
            $mode = $overwrite ? 'overwrite' : 'no overwrite';

            yield \sprintf('simple child merge (%s)', $mode) => [
                'setup' => static function () use ($no): Specification {
                    $specification = new Specification();
                    $specification->info = new OA\Info(version: $no);

                    return $specification;
                },
                'merge' => [
                    'info' => ['title' => $yes, 'version' => $yes],
                ],
                'overwrite' => $overwrite,
                'assert' => [
                    'info' => ['title' => $yes, 'version' => $overwrite ? $yes : $no],
                ] + $assertDefaults,
            ];

            yield \sprintf('indexed collection merge (%s)', $mode) => [
                'setup' => static function () use ($setupDefaults, $no): Specification {
                    $specification = $setupDefaults();
                    $specification->schemas[] = new OA\Schema(title: $no, component: $no);

                    return $specification;
                },
                'merge' => [
                    'components' => [
                        'schemas' => [
                            $no => ['title' => $yes, 'description' => $yes],
                        ],
                    ],
                ],
                'overwrite' => $overwrite,
                'assert' => [
                    'components' => [
                        'schemas' => [
                            $no => ['title' => $overwrite ? $yes : $no, 'description' => $yes],
                        ],
                    ],
                ] + $assertDefaults,
            ];

            yield \sprintf('collection merge (%s)', $mode) => [
                'setup' => static function () use ($setupDefaults, $no): Specification {
                    $specification = $setupDefaults();
                    $specification->tags[] = new OA\Tag(name: $no);

                    return $specification;
                },
                'merge' => [
                    'tags' => [
                        // a new tag is appended
                        ['name' => $yes],
                        // an identical tag is not appended
                        ['name' => $no],
                        // the classic model appended this one (tag names must be unique, the classic test
                        // noted it "should not append since the name already exists"); tags are now told
                        // apart by name, so it is merged into the existing tag instead
                        ['name' => $no, 'description' => $yes],
                    ],
                ],
                'overwrite' => $overwrite,
                'assert' => [
                    'tags' => [
                        ['name' => $no, 'description' => $yes],
                        ['name' => $yes],
                    ],
                ] + $assertDefaults,
            ];

            yield \sprintf('collection merge of an existing tag (%s)', $mode) => [
                'setup' => static function () use ($setupDefaults, $no): Specification {
                    $specification = $setupDefaults();
                    $specification->tags[] = new OA\Tag(name: $no, description: $no);

                    return $specification;
                },
                'merge' => [
                    'tags' => [
                        ['name' => $no, 'description' => $yes],
                    ],
                ],
                'overwrite' => $overwrite,
                'assert' => [
                    'tags' => [
                        ['name' => $no, 'description' => $overwrite ? $yes : $no],
                    ],
                ] + $assertDefaults,
            ];

            yield \sprintf('operation merge (%s)', $mode) => [
                'setup' => static function () use ($setupDefaults, $no): Specification {
                    $specification = $setupDefaults();
                    $specification->operations[] = new OA\Operation(
                        path: '/foo',
                        method: 'get',
                        summary: $no,
                        tags: [$no],
                        parameters: [new OA\Parameter(name: 'bar', in: 'query', description: $no)],
                        responses: [new OA\Response(response: 200, description: $no)],
                        x: ['foo' => $no],
                    );

                    return $specification;
                },
                'merge' => [
                    'paths' => [
                        '/foo' => [
                            'get' => [
                                'summary' => $yes,
                                'description' => $yes,
                                'tags' => [$yes],
                                'parameters' => [
                                    ['name' => 'bar', 'in' => 'query', 'description' => $yes, 'required' => true],
                                    ['name' => 'bar', 'in' => 'header'],
                                ],
                                'responses' => [
                                    '200' => ['description' => $yes],
                                    '404' => ['description' => $yes],
                                ],
                                'x-foo' => $yes,
                                'x-bar' => $yes,
                            ],
                        ],
                    ],
                ],
                'overwrite' => $overwrite,
                'assert' => [
                    'paths' => [
                        '/foo' => [
                            'get' => [
                                'summary' => $overwrite ? $yes : $no,
                                'description' => $yes,
                                // lists of scalars are merged into a list of unique values
                                'tags' => [$no, $yes],
                                // parameters are told apart by name and location
                                'parameters' => [
                                    ['name' => 'bar', 'in' => 'query', 'description' => $overwrite ? $yes : $no, 'required' => true],
                                    ['name' => 'bar', 'in' => 'header'],
                                ],
                                // responses are told apart by status code
                                'responses' => [
                                    '200' => ['description' => $overwrite ? $yes : $no],
                                    '404' => ['description' => $yes],
                                ],
                                'x-foo' => $overwrite ? $yes : $no,
                                'x-bar' => $yes,
                            ],
                        ],
                    ],
                ] + $assertDefaults,
            ];
        }

        yield 'Parse server url with variables, see https://github.com/nelmio/NelmioApiDocBundle/issues/1691' => [
            'setup' => $setupDefaults,
            'merge' => [
                'servers' => [
                    [
                        'url' => 'https://api.example.com/secured/{version}',
                        'variables' => ['version' => ['default' => 'v1']],
                    ],
                ],
            ],
            'overwrite' => false,
            'assert' => [
                'servers' => [
                    [
                        'url' => 'https://api.example.com/secured/{version}',
                        'variables' => ['version' => ['default' => 'v1']],
                    ],
                ],
            ] + $assertDefaults,
        ];

        $merge = [
            'servers' => [
                ['url' => 'http'],
                ['url' => 'https'],
            ],
            'paths' => [
                '/path/to/resource' => [
                    'post' => [
                        'responses' => [
                            '200' => [
                                '$ref' => '#/components/responses/default',
                            ],
                        ],
                        'requestBody' => [
                            'description' => 'request foo',
                            'content' => [
                                'foo-request' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['baz', 'bar'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'tags' => [
                ['name' => 'baz'],
                ['name' => 'foo'],
                ['name' => 'baz'],
                ['name' => 'foo'],
                ['name' => 'foo'],
            ],
            'components' => [
                'responses' => [
                    'default' => [
                        'description' => 'default response',
                        'headers' => [
                            'foo-header' => [
                                'schema' => [
                                    'type' => 'array',
                                    'items' => [
                                        'type' => 'string',
                                        'enum' => ['foo', 'bar', 'baz'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $heavyAssert = array_merge(
            $assertDefaults,
            $merge,
            ['tags' => \array_slice($merge['tags'], 0, 2, true)]
        );

        yield 'heavy nested merge array' => [
            'setup' => $setupDefaults,
            'merge' => $merge,
            'overwrite' => false,
            'assert' => $heavyAssert,
        ];

        yield 'heavy nested merge array object' => [
            'setup' => $setupDefaults,
            'merge' => new \ArrayObject([
                'servers' => [
                    ['url' => 'http'],
                    ['url' => 'https'],
                ],
                'paths' => [
                    '/path/to/resource' => [
                        'post' => new \ArrayObject([
                            'responses' => [
                                '200' => [
                                    '$ref' => '#/components/responses/default',
                                ],
                            ],
                            'requestBody' => new \ArrayObject([
                                'description' => 'request foo',
                                'content' => [
                                    'foo-request' => [
                                        'schema' => [
                                            'required' => ['baz', 'bar'],
                                            'type' => 'object',
                                        ],
                                    ],
                                ],
                            ]),
                        ]),
                    ],
                ],
                'tags' => new \ArrayObject([
                    ['name' => 'baz'],
                    ['name' => 'foo'],
                    new \ArrayObject(['name' => 'baz']),
                    ['name' => 'foo'],
                    ['name' => 'foo'],
                ]),
                'components' => new \ArrayObject([
                    'responses' => [
                        'default' => [
                            'description' => 'default response',
                            'headers' => new \ArrayObject([
                                'foo-header' => new \ArrayObject([
                                    'schema' => new \ArrayObject([
                                        'type' => 'array',
                                        'items' => new \ArrayObject([
                                            'type' => 'string',
                                            'enum' => ['foo', 'bar', 'baz'],
                                        ]),
                                    ]),
                                ]),
                            ]),
                        ],
                    ],
                ]),
            ]),
            'overwrite' => false,
            'assert' => $heavyAssert,
        ];

        // the classic Util::merge() also accepted a whole OA\OpenApi annotation; a specification is now
        // built from its spec attributes, merged with the attribute level helpers
        yield 'heavy nested merge spec attributes' => [
            'setup' => $setupDefaults,
            'merge' => static function (Specification $specification, bool $overwrite): void {
                $specification->servers = Util::mergeList($specification->servers, [
                    new OA\Server(url: 'http'),
                    new OA\Server(url: 'https'),
                ], $overwrite);

                Util::mergeAttribute(Util::getOperation($specification, '/path/to/resource', 'post'), new OA\Operation(
                    requestBody: new OA\RequestBody(
                        description: 'request foo',
                        content: [
                            new OA\MediaType(
                                mediaType: 'foo-request',
                                schema: new OA\Schema(type: 'object', required: ['baz', 'bar']),
                            ),
                        ],
                    ),
                    responses: [
                        new OA\Response(response: '200', ref: '#/components/responses/default'),
                    ],
                ), $overwrite);

                $specification->tags = Util::mergeList($specification->tags, [
                    new OA\Tag(name: 'baz'),
                    new OA\Tag(name: 'foo'),
                    new OA\Tag(name: 'baz'),
                    new OA\Tag(name: 'foo'),
                    new OA\Tag(name: 'foo'),
                ], $overwrite);

                $specification->responses[] = new OA\Response(
                    description: 'default response',
                    headers: [
                        new OA\Header(
                            header: 'foo-header',
                            schema: new OA\Schema(
                                type: 'array',
                                items: new OA\Schema(type: 'string', enum: ['foo', 'bar', 'baz']),
                            ),
                        ),
                    ],
                    component: 'default',
                );
            },
            'overwrite' => false,
            'assert' => $heavyAssert,
        ];
    }

    public function testMergeDocumentKeepsTheRequestBodyOfAGetOperation(): void
    {
        $specification = new Specification();
        Util::mergeDocument($specification, [
            'paths' => [
                '/path/to/resource' => [
                    'get' => [
                        'requestBody' => [
                            'description' => 'request foo',
                            'content' => [
                                'foo-request' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['baz', 'bar'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $requestBody = Util::getOperation($specification, '/path/to/resource', 'get')->requestBody;
        self::assertInstanceOf(OA\RequestBody::class, $requestBody);
        self::assertSame('request foo', $requestBody->description);
        $schema = Util::getMediaType($requestBody, 'foo-request')->schema;
        self::assertInstanceOf(OA\Schema::class, $schema);
        self::assertSame('object', $schema->type);
        self::assertSame(['baz', 'bar'], $schema->required);
        self::assertCount(1, $specification->operations);
    }

    public function testMergeFromAttribute(): void
    {
        $schema = new OA\Schema(title: 'first', description: 'old');
        Util::merge($schema, new OA\Schema(title: 'second', description: 'new'), true);

        self::assertSame('new', $schema->description);
        self::assertSame('second', $schema->title);

        $schema = new OA\Schema(title: 'first', description: 'old');
        Util::merge($schema, new OA\Schema(title: 'second', description: 'new', format: 'date'), false);

        self::assertSame('old', $schema->description);
        self::assertSame('first', $schema->title);
        self::assertSame('date', $schema->format);
    }

    public function testMergeFromArray(): void
    {
        $schema = new OA\Schema(title: 'first');
        Util::merge($schema, ['title' => 'second', 'description' => 'new', 'x-foo' => 'bar'], false);

        self::assertSame('first', $schema->title);
        self::assertSame('new', $schema->description);
        self::assertSame(['foo' => 'bar'], $schema->x);

        Util::merge($schema, new \ArrayObject(['title' => 'second']), true);
        self::assertSame('second', $schema->title);
    }

    public function testMergeDocumentAddsThenMergesTheExternalDocs(): void
    {
        $specification = new Specification();

        Util::mergeDocument($specification, ['externalDocs' => ['url' => 'https://example.com']]);
        Util::mergeDocument($specification, ['externalDocs' => ['url' => 'https://example.org', 'description' => 'More']]);

        self::assertCount(1, $specification->externalDocs);
        self::assertSame('https://example.com', $specification->externalDocs[0]->url);
        self::assertSame('More', $specification->externalDocs[0]->description);
    }

    public function testMergeDocumentMergesThePathLevelFields(): void
    {
        $specification = new Specification();

        Util::mergeDocument($specification, ['paths' => ['/foo' => ['summary' => 'Foo']]]);
        Util::mergeDocument($specification, ['paths' => ['/foo' => ['summary' => 'Bar', 'description' => 'All about foo']]]);

        $pathItem = Util::getPathItem($specification, '/foo');
        self::assertSame('Foo', $pathItem->summary);
        self::assertSame('All about foo', $pathItem->description);
    }

    public function testMergeNormalizesDecodedObjects(): void
    {
        $schema = new OA\Schema();
        $decoded = json_decode('{"type": "integer", "example": 7}', false, 512, \JSON_THROW_ON_ERROR);

        Util::merge($schema, ['allOf' => [$decoded]]);

        self::assertInstanceOf(OA\Schema::class, $schema->allOf[0]);
        self::assertSame('integer', $schema->allOf[0]->type);
        self::assertSame(7, $schema->allOf[0]->example);
    }

    public function testMergeKeepsOrReplacesListsThatAreNeitherAttributesNorScalars(): void
    {
        $schema = new OA\Schema(example: [[1, 2]]);

        Util::merge($schema, new OA\Schema(example: [[3, 4]]));
        self::assertSame([[1, 2]], $schema->example);

        Util::merge($schema, new OA\Schema(example: [[3, 4]]), true);
        self::assertSame([[3, 4]], $schema->example);
    }

    public function testMergeCompletesOrReplacesMaps(): void
    {
        $schema = new OA\Schema(example: ['a' => 1, 'b' => 2]);

        Util::merge($schema, new OA\Schema(example: ['b' => 3, 'c' => 4]));
        self::assertSame(['a' => 1, 'b' => 2, 'c' => 4], $schema->example);

        Util::merge($schema, new OA\Schema(example: ['b' => 5]), true);
        self::assertSame(['a' => 1, 'b' => 5, 'c' => 4], $schema->example);
    }

    public function testMergeArrayIntoPropertyMergesItsSchema(): void
    {
        $property = new OA\Property(property: 'foo');
        Util::merge($property, ['type' => 'string', 'format' => 'date']);

        self::assertSame('foo', $property->property);
        self::assertSame('string', $property->schema?->type);
        self::assertSame('date', $property->schema->format);
    }

    public function testMergeMergesStringArrayTagsOnOperation(): void
    {
        $operation = new OA\Operation(tags: ['a']);
        Util::merge($operation, ['tags' => ['b', 'a']], false);

        self::assertSame(['a', 'b'], $operation->tags);
    }

    /**
     * @return array<string, mixed>
     */
    private static function build(Specification $specification): array
    {
        $builder = new OpenApiBuilder();
        // the classic test asserted on the merged document only, without the tags of the operations
        // added to the document tags
        $builder->removeAugmenter(Augmenter\Tags::class);

        // decoded from JSON, as the classic test did
        return json_decode(json_encode($builder->build(DescribesSpecification::from($specification)), \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
    }
}
