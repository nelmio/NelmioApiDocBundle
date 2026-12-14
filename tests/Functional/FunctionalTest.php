<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\PropertyInfo\Type as LegacyType;

class FunctionalTest extends WebTestCase
{
    /**
     * @param \stdClass|array<mixed> $value
     *
     * @return array<mixed>
     */
    private static function toArray(\stdClass|array $value): array
    {
        return json_decode(json_encode($value, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
    }

    protected function setUp(): void
    {
        parent::setUp();

        static::createClient([], ['HTTP_HOST' => 'api.example.com']);
    }

    public function testConfiguredDocumentation(): void
    {
        self::assertEquals('My Default App', $this->getOpenApiObject()->info->title);
        self::assertEquals('ab1234567890', $this->getOpenApiObject()->info->{'x-buildHash'});
        self::assertEquals('My Test App', $this->getOpenApiObject('test')->info->title);
    }

    public function testUndocumentedAction(): void
    {
        $api = $this->getOpenApiObject();

        $this->assertNotHasPath('/undocumented', $api);
        $this->assertNotHasPath('/api/admin', $api);
    }

    #[DataProvider('provideArticleRoute')]
    public function testFetchArticleAction(string $articleRoute): void
    {
        $operation = $this->getOperation($articleRoute, 'get');

        $this->assertHasResponse('200', $operation);
        $response = $this->getOperationResponse($operation, '200');
        self::assertEquals('#/components/schemas/Article', $response->content->{'application/json'}->schema->{'$ref'});

        // Ensure that groups are supported
        $articleModel = $this->getModel('Article');
        self::assertCount(1, (array) $articleModel->properties);
        $this->assertHasProperty('author', $articleModel);
        self::assertSame('#/components/schemas/User', $this->getProperty($articleModel, 'author')->{'$ref'});
        $this->assertNotHasProperty('author', $this->getProperty($articleModel, 'author'));
    }

    public static function provideArticleRoute(): \Generator
    {
        yield 'Annotations' => ['/api/article/{id}'];

        yield 'Attributes' => ['/api/article_attributes/{id}'];
    }

    public function testFilteredAction(): void
    {
        $openApi = $this->getOpenApiObject();

        $this->assertNotHasPath('/filtered', $openApi);
    }

    /**
     * Tests that the paths are automatically resolved in Swagger annotations.
     */
    #[DataProvider('swaggerActionPathsProvider')]
    public function testSwaggerAction(string $path): void
    {
        $operation = $this->getOperation($path, 'get');

        $this->assertHasResponse('201', $operation);
        $response = $this->getOperationResponse($operation, '201');
        self::assertEquals('An example resource', $response->description);
    }

    public static function swaggerActionPathsProvider(): \Generator
    {
        yield ['/api/swagger'];

        yield ['/api/swagger2'];
    }

    public function testAnnotationWithManualPath(): void
    {
        $path = $this->getPath('/api/swagger2');
        self::assertObjectNotHasProperty('post', $path);

        $operation = $this->getOperation('/api/swagger', 'get');
        $this->assertNotHasParameter('Accept-Version', 'header', $operation);

        $operation = $this->getOperation('/api/swagger2', 'get');
        $this->assertHasParameter('Accept-Version', 'header', $operation);
    }

    #[DataProvider('implicitSwaggerActionMethodsProvider')]
    public function testImplicitSwaggerAction(string $method): void
    {
        $operation = $this->getOperation('/api/swagger/implicit', $method);

        self::assertEquals(['implicit'], $operation->tags);

        $this->assertHasResponse('201', $operation);
        $response = $this->getOperationResponse($operation, '201');
        self::assertEquals('Operation automatically detected', $response->description);
        self::assertEquals('#/components/schemas/User2', $response->content->{'application/json'}->schema->{'$ref'});

        if ('get' === $method) {
            // swagger-php does not write a request body for a GET operation
            self::assertObjectNotHasProperty('requestBody', $operation);

            return;
        }

        self::assertObjectHasProperty('requestBody', $operation);
        $requestBody = $operation->requestBody;
        self::assertEquals('This is a request body', $requestBody->description);
        self::assertEquals('array', $requestBody->content->{'application/json'}->schema->type);
        self::assertEquals('#/components/schemas/User', $requestBody->content->{'application/json'}->schema->items->{'$ref'});
    }

    public static function implicitSwaggerActionMethodsProvider(): \Generator
    {
        yield ['get'];

        yield ['post'];
    }

    public function testUserAction(): void
    {
        $operation = $this->getOperation('/api/test/{user}', 'get');

        self::assertObjectNotHasProperty('security', $operation);
        self::assertObjectNotHasProperty('summary', $operation);
        self::assertObjectNotHasProperty('description', $operation);
        self::assertObjectNotHasProperty('deprecated', $operation);
        $this->assertHasResponse(200, $operation);

        $this->assertHasParameter('user', 'path', $operation);
        $parameter = $this->getParameter($operation, 'user', 'path');
        self::assertTrue($parameter->required);
        self::assertEquals('string', $parameter->schema->type);
        self::assertEquals('/foo/', $parameter->schema->pattern);
        self::assertObjectNotHasProperty('format', $parameter->schema);
    }

    public function testDeprecatedAction(): void
    {
        $operation = $this->getOperation('/api/deprecated', 'get');

        self::assertEquals('This action is deprecated.', $operation->summary);
        self::assertEquals('Please do not use this action.', $operation->description);
        self::assertTrue($operation->deprecated);
    }

    public function testApiPlatform(): void
    {
        $this->getOperation('/api/dummies', 'get');
        $this->getOperation('/api/foo', 'get');
        $this->getOperation('/api/foo', 'post');
        $this->getOperation('/api/dummies/{id}', 'get');
    }

    public function testUserModel(): void
    {
        self::assertEquals(
            [
                'type' => 'object',
                'properties' => [
                    'money' => [
                        'type' => 'number',
                        'format' => 'float',
                        'default' => 0.0,
                    ],
                    'id' => [
                        'type' => 'integer',
                        'description' => 'User id',
                        'readOnly' => true,
                        'title' => 'userid',
                        'example' => 1,
                        'default' => null,
                    ],
                    'email' => [
                        'type' => 'string',
                        'readOnly' => false,
                    ],
                    'roles' => [
                        'title' => 'roles',
                        'type' => 'array',
                        'description' => 'User roles',
                        'example' => '["ADMIN","SUPERUSER"]',
                        'items' => ['type' => 'string'],
                        'default' => ['user'],
                    ],
                    'location' => [
                        'title' => 'User Location.',
                        'type' => 'string',
                    ],
                    'friendsNumber' => [
                        'type' => 'string',
                    ],
                    'creationDate' => [
                        'type' => 'string',
                        'format' => 'date-time',
                    ],
                    'users' => [
                        'items' => [
                            '$ref' => '#/components/schemas/User2',
                        ],
                        'type' => 'array',
                    ],
                    'friend' => [
                        'oneOf' => [
                            ['$ref' => '#/components/schemas/User2'],
                            ['type' => 'object', 'nullable' => true, 'enum' => [null]],
                        ],
                    ],
                    'friends' => [
                        'nullable' => true,
                        'items' => [
                            '$ref' => '#/components/schemas/User2',
                        ],
                        'type' => 'array',
                        'default' => [],
                    ],
                    'dummy' => [
                        '$ref' => '#/components/schemas/Dummy',
                    ],
                    'status' => [
                        'type' => 'string',
                        'enum' => ['disabled', 'enabled'],
                    ],
                    'dateAsInterface' => [
                        'type' => 'string',
                        'format' => 'date-time',
                    ],
                ],
                'required' => [
                    'email',
                    'location',
                    'friendsNumber',
                    'creationDate',
                    'users',
                    'status',
                    'dateAsInterface',
                    'dummy',
                ],
            ],
            LegacyNullable::upgrade(self::toArray($this->getModel('User2')))
        );
    }

    public function testFormSupport(): void
    {
        self::assertEquals([
            'type' => 'object',
            'description' => 'this is the description of an user',
            'properties' => [
                'strings' => [
                    'items' => ['type' => 'string'],
                    'type' => 'array',
                ],
                'dummy' => ['$ref' => '#/components/schemas/DummyType'],
                'dummies' => [
                    'items' => ['$ref' => '#/components/schemas/DummyType'],
                    'type' => 'array',
                ],
                'empty_dummies' => [
                    'items' => ['$ref' => '#/components/schemas/DummyEmptyType'],
                    'type' => 'array',
                ],
                'quz' => [
                    'type' => 'string',
                    'description' => 'User type.',
                ],
                'entity' => [
                    'type' => 'string',
                    'format' => 'Entity id',
                ],
                'entities' => [
                    'type' => 'array',
                    'format' => '[Entity id]',
                    'items' => ['type' => 'string'],
                ],
                'document' => [
                    'type' => 'string',
                    'format' => 'Document id',
                ],
                'documents' => [
                    'type' => 'array',
                    'format' => '[Document id]',
                    'items' => ['type' => 'string'],
                ],
                'extended_builtin' => [
                    'type' => 'string',
                    'enum' => ['foo', 'bar'],
                ],
                'save' => [
                ],
            ],
            'required' => ['dummy', 'dummies', 'entity', 'entities', 'document', 'documents', 'extended_builtin'],
        ], self::toArray($this->getModel('UserType')));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'bar' => [
                    'type' => 'string',
                ],
                'foo' => [
                    'type' => 'string',
                    'enum' => ['male', 'female'],
                ],
                'boo' => [
                    'type' => 'boolean',
                    'enum' => [true, false],
                ],
                'foz' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'string',
                        'enum' => ['male', 'female'],
                    ],
                ],
                'baz' => [
                    'type' => 'boolean',
                ],
                'bey' => [
                    'type' => 'integer',
                ],
                'password' => [
                    'type' => 'object',
                    'required' => ['first_field', 'second'],
                    'properties' => [
                        'first_field' => [
                            'type' => 'string',
                            'format' => 'password',
                        ],
                        'second' => [
                            'type' => 'string',
                            'format' => 'password',
                        ],
                    ],
                ],
            ],
            'required' => ['foo', 'foz', 'password'],
        ], self::toArray($this->getModel('DummyType')));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'quz' => [
                    '$ref' => '#/components/schemas/User2',
                ],
            ],
            'required' => ['quz'],
        ], self::toArray($this->getModel('FormWithModel')));
    }

    public function testFormSupportWithRenamedModel(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'quz' => [
                    '$ref' => '#/components/schemas/User2',
                ],
            ],
            'required' => ['quz'],
        ], self::toArray($this->getModel('FormWithModel')));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'quz' => [
                    '$ref' => '#/components/schemas/User2',
                ],
            ],
            'required' => ['quz'],
        ], self::toArray($this->getModel('RenamedFormWithModel')));
    }

    #[DataProvider('provideSecurityRoute')]
    public function testSecurityAction(string $route): void
    {
        $operation = $this->getOperation($route, 'get');

        $expected = [
            ['api_key' => []],
            ['basic' => []],
            ['oauth2' => ['scope_1']],
        ];
        self::assertEquals($expected, self::toArray($operation->security));
    }

    public static function provideSecurityRoute(): \Generator
    {
        yield 'Annotations' => ['/api/security'];

        yield 'Attributes' => ['/api/security_attributes'];
    }

    #[DataProvider('provideSecurityOverrideRoute')]
    public function testSecurityOverrideAction(string $route): void
    {
        $operation = $this->getOperation($route, 'get');
        self::assertSame([], self::toArray($operation->security));
    }

    public static function provideSecurityOverrideRoute(): \Generator
    {
        yield 'Annotations' => ['/api/securityOverride'];

        yield 'Attributes' => ['/api/security_override_attributes'];
    }

    public function testInlinePHP81Parameters(): void
    {
        $operation = $this->getOperation('/api/inline_path_parameters', 'get');
        self::assertCount(1, $operation->parameters);
        self::assertSame('path', $operation->parameters[0]->in);
        self::assertSame($operation->parameters[0]->name, 'product_id');
        self::assertSame($operation->parameters[0]->schema->type, 'string');
    }

    public function testClassSecurityAction(): void
    {
        $operation = $this->getOperation('/api/security/class', 'get');

        $expected = [
            ['basic' => []],
        ];
        self::assertEquals($expected, self::toArray($operation->security));
    }

    public function testSymfonyConstraintDocumentation(): void
    {
        $modelName = 'SymfonyConstraints';

        $expected = [
            'required' => [
                'propertyNotBlank',
                'propertyNotNull',
                'propertyAssertLength',
                'propertyRegex',
                'propertyCount',
                'propertyChoice',
                'propertyChoiceWithCallback',
                'propertyChoiceWithCallbackWithoutClass',
                'propertyChoiceWithMultiple',
                'propertyChoiceWithMultipleOldAnnotation',
                'propertyChoiceWithMatchFalse',
                'propertyExpression',
                'propertyRange',
                'propertyRangeDate',
                'propertyLessThan',
                'propertyLessThanDate',
                'propertyLessThanOrEqual',
                'propertyLessThanOrEqualDate',
                'propertyGreaterThan',
                'propertyGreaterThanDate',
                'propertyGreaterThanOrEqual',
                'propertyGreaterThanOrEqualDate',
                'propertyWithCompoundValidationRule',
            ],
            'properties' => [
                'propertyNotBlank' => [
                    'type' => 'integer',
                    'maxItems' => 10,
                    'minItems' => 0,
                ],
                'propertyNotNull' => [
                    'type' => 'integer',
                ],
                'propertyAssertLength' => [
                    'type' => 'integer',
                    'maxLength' => '50',
                    'minLength' => '0',
                ],
                'propertyRegex' => [
                    'type' => 'integer',
                    'pattern' => '.*[a-z]{2}.*',
                ],
                'propertyCount' => [
                    'type' => 'integer',
                    'maxItems' => '10',
                    'minItems' => '0',
                ],
                'propertyChoice' => [
                    'type' => 'integer',
                    'enum' => ['choice1', 'choice2'],
                ],
                'propertyChoiceWithCallback' => [
                    'type' => 'integer',
                    'enum' => ['choice1', 'choice2'],
                ],
                'propertyChoiceWithCallbackWithoutClass' => [
                    'type' => 'integer',
                    'enum' => ['choice1', 'choice2'],
                ],
                'propertyChoiceWithMultiple' => [
                    'type' => 'array',
                    'items' => [
                        'enum' => ['choice1', 'choice2'],
                    ],
                ],
                'propertyChoiceWithMultipleOldAnnotation' => [
                    'type' => 'array',
                    'items' => [
                        'enum' => ['choice1', 'choice2'],
                    ],
                ],
                'propertyChoiceWithMatchFalse' => [
                    'type' => 'string',
                    'not' => [
                        'enum' => ['choice1', 'choice2'],
                    ],
                ],
                'propertyExpression' => [
                    'type' => 'integer',
                ],
                'propertyRange' => [
                    'type' => 'integer',
                    'maximum' => 5,
                    'minimum' => 1,
                ],
                'propertyRangeDate' => [
                    'type' => 'string',
                    'format' => 'date-time',
                ],
                'propertyLessThan' => [
                    'type' => 'integer',
                    'exclusiveMaximum' => true,
                    'maximum' => 42,
                ],
                'propertyLessThanDate' => [
                    'type' => 'string',
                    'format' => 'date-time',
                ],
                'propertyLessThanOrEqual' => [
                    'type' => 'integer',
                    'maximum' => 23,
                ],
                'propertyLessThanOrEqualDate' => [
                    'type' => 'string',
                    'format' => 'date-time',
                ],
                'propertyGreaterThan' => [
                    'type' => 'integer',
                    'exclusiveMinimum' => true,
                    'minimum' => 42,
                ],
                'propertyGreaterThanDate' => [
                    'type' => 'string',
                    'format' => 'date-time',
                ],
                'propertyGreaterThanOrEqual' => [
                    'type' => 'integer',
                    'minimum' => 23,
                ],
                'propertyGreaterThanOrEqualDate' => [
                    'type' => 'string',
                    'format' => 'date-time',
                ],
                'propertyWithCompoundValidationRule' => [
                    'type' => 'integer',
                    'maximum' => 5,
                    'exclusiveMaximum' => true,
                    'minimum' => 0,
                    'exclusiveMinimum' => true,
                ],
            ],
            'type' => 'object',
        ];

        self::assertEquals($expected, self::toArray($this->getModel($modelName)));
    }

    public function testConfigReference(): void
    {
        $operation = $this->getOperation('/api/configReference', 'get');
        self::assertEquals('#/components/schemas/Test', $this->getOperationResponse($operation, '200')->{'$ref'});
        self::assertEquals('#/components/responses/201', $this->getOperationResponse($operation, '201')->{'$ref'});
    }

    public function testOperationsWithOtherAnnotationsAction(): void
    {
        $getOperation = $this->getOperation('/api/multi-annotations', 'get');
        self::assertSame('This is the get operation', $getOperation->description);
        self::assertSame('Worked well!', $this->getOperationResponse($getOperation, 200)->description);

        $postOperation = $this->getOperation('/api/multi-annotations', 'post');
        self::assertSame('This is post', $postOperation->description);
        self::assertSame('Worked well!', $this->getOperationResponse($postOperation, 200)->description);
    }

    public function testNoDuplicatedParameters(): void
    {
        $this->assertHasPath('/api/article/{id}', $this->getOpenApiObject());
        $this->assertNotHasParameter('id', 'path', $this->getOperation('/api/article/{id}', 'get'));
    }

    public function testSerializedNameAction(): void
    {
        $model = $this->getModel('SerializedNameEntity');

        self::assertCount(2, (array) $model->properties);

        $this->assertNotHasProperty('foo', $model);
        $this->assertHasProperty('notfoo', $model);

        $this->assertNotHasProperty('bar', $model);
        $this->assertHasProperty('notwhatyouthink', $model);
    }

    public function testCompoundEntityAction(): void
    {
        self::assertEquals([
            'type' => 'object',
            'required' => ['complex', 'arrayOfArrayComplex'],
            'properties' => [
                'complex' => [
                    'oneOf' => [
                        [
                            'type' => 'integer',
                        ],
                        [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntity',
                            ],
                        ],
                    ],
                ],
                'nullableComplex' => [
                    'oneOf' => [
                        class_exists(LegacyType::class) ? [
                            'type' => 'integer',
                            'nullable' => true,
                        ] : [
                            'type' => 'integer',
                        ],
                        [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntity',
                            ],
                        ],
                        ['type' => 'object', 'nullable' => true, 'enum' => [null]],
                    ],
                ],
                'complexNested' => [
                    'oneOf' => [
                        class_exists(LegacyType::class) ? [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntityNested',
                            ],
                            'nullable' => true,
                        ] : [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntityNested',
                            ],
                        ],
                        [
                            'type' => 'string',
                        ],
                        ['type' => 'object', 'nullable' => true, 'enum' => [null]],
                    ],
                ],
                'arrayOfArrayComplex' => [
                    'oneOf' => [
                        [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntityNested',
                            ],
                        ],
                        [
                            'type' => 'array',
                            'items' => [
                                'type' => 'array',
                                'items' => [
                                    '$ref' => '#/components/schemas/CompoundEntityNested',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], LegacyNullable::upgrade(self::toArray($this->getModel('CompoundEntity'))));

        self::assertEquals([
            'type' => 'object',
            'required' => ['complex'],
            'properties' => [
                'complex' => [
                    'oneOf' => [
                        [
                            'type' => 'integer',
                        ],
                        [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntity',
                            ],
                        ],
                    ],
                ],
                'nullableComplex' => [
                    'oneOf' => [
                        class_exists(LegacyType::class) ? [
                            'type' => 'integer',
                            'nullable' => true,
                        ] : [
                            'type' => 'integer',
                        ],
                        [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntity',
                            ],
                        ],
                        ['type' => 'object', 'nullable' => true, 'enum' => [null]],
                    ],
                ],
                'complexNested' => [
                    'oneOf' => [
                        class_exists(LegacyType::class) ? [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntityNested',
                            ],
                            'nullable' => true,
                        ] : [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/CompoundEntityNested',
                            ],
                        ],
                        [
                            'type' => 'string',
                        ],
                        ['type' => 'object', 'nullable' => true, 'enum' => [null]],
                    ],
                ],
            ],
        ], LegacyNullable::upgrade(self::toArray($this->getModel('CompoundEntityNested'))));
    }

    public function testInvokableController(): void
    {
        $operation = $this->getOperation('/api/invoke', 'get');
        self::assertSame('Invokable!', $this->getOperationResponse($operation, 200)->description);
    }

    public function testDefaultOperationId(): void
    {
        $operation = $this->getOperation('/api/article/{id}', 'get');
        self::assertEquals('get_api_nelmio_apidoc_tests_functional_api_fetcharticle', $operation->operationId);
    }

    public function testNamedRouteOperationId(): void
    {
        $operation = $this->getOperation('/api/named_route-operation-id', 'get');
        self::assertEquals('get_api_named_route_operation_id', $operation->operationId);

        $operation = $this->getOperation('/api/named_route-operation-id', 'post');
        self::assertEquals('post_api_named_route_operation_id', $operation->operationId);
    }

    public function testCustomOperationId(): void
    {
        $operation = $this->getOperation('/api/custom-operation-id', 'get');
        self::assertEquals('get-custom-operation-id', $operation->operationId);

        $operation = $this->getOperation('/api/custom-operation-id', 'post');
        self::assertEquals('post-custom-operation-id', $operation->operationId);
    }

    /**
     * Related to https://github.com/nelmio/NelmioApiDocBundle/issues/1756
     * Ensures private/protected properties are not exposed, just like the symfony serializer does.
     */
    public function testPrivateProtectedExposure(): void
    {
        // Ensure that groups are supported
        $model = $this->getModel('PrivateProtectedExposure');
        self::assertCount(1, (array) $model->properties);
        $this->assertHasProperty('publicField', $model);
        $this->assertNotHasProperty('privateField', $model);
        $this->assertNotHasProperty('protectedField', $model);
        $this->assertNotHasProperty('protected', $model);
    }

    public function testModelsWithDiscriminatorMapAreLoadedWithOpenApiPolymorphism(): void
    {
        $model = $this->getModel('SymfonyDiscriminator');

        self::assertObjectHasProperty('discriminator', $model);
        self::assertSame('type', $model->discriminator->propertyName);
        self::assertCount(2, (array) $model->discriminator->mapping);
        self::assertObjectHasProperty('one', $model->discriminator->mapping);
        self::assertObjectHasProperty('two', $model->discriminator->mapping);
        self::assertObjectHasProperty('oneOf', $model);
        self::assertCount(2, $model->oneOf);
    }

    public function testModelsWithDiscriminatorMapAreLoadedWithOpenApiPolymorphismWhenUsingFileConfiguration(): void
    {
        $model = $this->getModel('SymfonyDiscriminatorFileMapping');

        self::assertObjectHasProperty('discriminator', $model);
        self::assertSame('type', $model->discriminator->propertyName);
        self::assertCount(2, (array) $model->discriminator->mapping);
        self::assertObjectHasProperty('one', $model->discriminator->mapping);
        self::assertObjectHasProperty('two', $model->discriminator->mapping);
        self::assertObjectHasProperty('oneOf', $model);
        self::assertCount(2, $model->oneOf);
    }

    public function testDiscriminatorMapLoadsChildrenModels(): void
    {
        // get model does its own assertions
        $this->getModel('SymfonyDiscriminatorOne');
        $this->getModel('SymfonyDiscriminatorTwo');
    }

    public function testNoAdditionalPropertiesSupport(): void
    {
        $model = $this->getModel('AddProp');

        self::assertFalse($model->additionalProperties);
    }

    public function testEnumSupport(): void
    {
        $model = $this->getModel('ArticleType81');

        self::assertSame('string', $model->type);
        self::assertCount(2, $model->enum);

        $model = $this->getModel('ArticleType81NotBacked');

        self::assertSame('object', $model->type, 'Non backed enums cannot be described');

        $model = $this->getModel('ArticleType81IntBacked');

        self::assertSame('integer', $model->type);
        self::assertCount(2, $model->enum);

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id' => [
                    'type' => 'integer',
                ],
                'type' => [
                    '$ref' => '#/components/schemas/ArticleType81',
                ],
                'intBackedType' => [
                    '$ref' => '#/components/schemas/ArticleType81IntBacked',
                ],
                'notBackedType' => [
                    '$ref' => '#/components/schemas/ArticleType81NotBacked',
                ],
                'nullableType' => [
                    'oneOf' => [
                        ['$ref' => '#/components/schemas/ArticleType81'],
                        ['type' => 'object', 'nullable' => true, 'enum' => [null]],
                    ],
                ],
            ],
            'required' => ['id', 'type', 'intBackedType', 'notBackedType'],
        ], LegacyNullable::upgrade(self::toArray($this->getModel('Article81'))));
    }

    public function testEntitiesWithOverriddenSchemaTypeDoNotReadOtherProperties(): void
    {
        $model = $this->getModel('EntityWithAlternateType');

        self::assertSame('array', $model->type);
        self::assertSame('string', $model->items->type);
        self::assertObjectNotHasProperty('properties', $model);
    }

    public function testEntityWithUuid(): void
    {
        self::assertEquals([
            'type' => 'object',
            'required' => ['id', 'name'],
            'properties' => [
                'id' => [
                    'type' => 'string',
                    'format' => 'uuid',
                ],
                'name' => [
                    'type' => 'string',
                ],
            ],
        ], self::toArray($this->getModel('EntityWithUuid')));
    }

    public function testEntityWithUlid(): void
    {
        self::assertEquals([
            'type' => 'object',
            'required' => ['id', 'name'],
            'properties' => [
                'id' => [
                    'type' => 'string',
                    'format' => 'ulid',
                ],
                'name' => [
                    'type' => 'string',
                ],
            ],
        ], self::toArray($this->getModel('EntityWithUlid')));
    }

    public function testEntityWithTranslatable(): void
    {
        self::assertEquals([
            'type' => 'object',
            'required' => ['translatable', 'translatableMessage'],
            'properties' => [
                'translatable' => [
                    'type' => 'string',
                ],
                'translatableMessage' => [
                    'type' => 'string',
                ],
            ],
        ], self::toArray($this->getModel('EntityWithTranslatable')));
    }

    public function testEntityWithIgnoredProperty(): void
    {
        self::assertEquals([
            'type' => 'object',
            'required' => ['regularProperty'],
            'properties' => [
                'regularProperty' => [
                    'type' => 'string',
                ],
            ],
        ], self::toArray($this->getModel('EntityWithIgnoredProperty')));
    }

    public function testEntitiesWithRefInSchemaDoNoReadOtherProperties(): void
    {
        $model = $this->getModel('EntityWithRef');

        self::assertObjectNotHasProperty('type', $model);
        self::assertSame('#/components/schemas/Test', $model->{'$ref'});
        self::assertObjectNotHasProperty('properties', $model);
    }

    public function testEntitiesWithObjectTypeStillReadProperties(): void
    {
        $model = $this->getModel('EntityWithObjectType');

        self::assertSame('object', $model->type);
        self::assertCount(1, (array) $model->properties);
        $property = $this->getProperty($model, 'notIgnored');
        self::assertSame('string', $property->type);
    }

    public function testFormsWithOverriddenSchemaTypeDoNotReadOtherProperties(): void
    {
        $model = $this->getModel('FormWithAlternateSchemaType');

        self::assertSame('string', $model->type);
        self::assertObjectNotHasProperty('properties', $model);
    }

    public function testFormWithRefInSchemaDoNoReadOtherProperties(): void
    {
        $model = $this->getModel('FormWithRefType');

        self::assertObjectNotHasProperty('type', $model);
        self::assertSame('#/components/schemas/Test', $model->{'$ref'});
        self::assertObjectNotHasProperty('properties', $model);
    }

    public function testFormCsrfIsOnlyDetectedIfCsrfExtensionIsEnabled(): void
    {
        // Make sure that test precondition is correct.
        $isCsrfFormExtensionEnabled = self::getContainer()->getParameter('form.type_extension.csrf.enabled');
        self::assertFalse($isCsrfFormExtensionEnabled, 'The test needs the csrf form extension to be disabled.');

        $model = $this->getModel('FormWithCsrfProtectionEnabledType');

        // Make sure that no token property was added
        self::assertCount(1, (array) $model->properties);
        $this->assertHasProperty('name', $model);
    }

    public function testEntityWithNullableSchemaSet(): void
    {
        $model = $this->getModel('EntityWithNullableSchemaSet');

        self::assertCount(6, (array) $model->properties);

        // nullablePropertyNullableNotSet
        self::assertTrue($model->properties->nullablePropertyNullableNotSet->nullable);

        // nullablePropertyNullableFalseSet
        self::assertObjectNotHasProperty('nullable', $model->properties->nullablePropertyNullableFalseSet);

        // nullablePropertyNullableTrueSet
        self::assertTrue($model->properties->nullablePropertyNullableTrueSet->nullable);

        // nonNullablePropertyNullableNotSet
        self::assertObjectNotHasProperty('nullable', $model->properties->nonNullablePropertyNullableNotSet);

        // nonNullablePropertyNullableFalseSet
        self::assertObjectNotHasProperty('nullable', $model->properties->nonNullablePropertyNullableFalseSet);

        // nonNullablePropertyNullableTrueSet
        self::assertTrue($model->properties->nonNullablePropertyNullableTrueSet->nullable);
    }

    public function testContextPassedToNameConverter(): void
    {
        $operation = $this->getOperation('/api/name_converter_context', 'get');

        $response = $this->getOperationResponse($operation, '200');
        self::assertEquals([
            'description' => '',
            'content' => [
                'application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/EntityThroughNameConverter'],
                ],
            ],
        ], self::toArray($response));

        self::assertEquals([
            'type' => 'object',
            'required' => [
                'name_converter_context_id',
                'name_converter_context_name',
                'name_converter_context_nested',
            ],
            'properties' => [
                'name_converter_context_id' => [
                    'type' => 'integer',
                ],
                'name_converter_context_name' => [
                    'type' => 'string',
                ],
                'name_converter_context_nested' => [
                    '$ref' => '#/components/schemas/EntityThroughNameConverterNested',
                ],
            ],
        ], self::toArray($this->getModel('EntityThroughNameConverter')));

        self::assertEquals([
            'type' => 'object',
            'required' => [
                'name_converter_context_someNestedId',
                'name_converter_context_someNestedName',
            ],
            'properties' => [
                'name_converter_context_someNestedId' => [
                    'type' => 'integer',
                ],
                'name_converter_context_someNestedName' => [
                    'type' => 'string',
                ],
            ],
        ], self::toArray($this->getModel('EntityThroughNameConverterNested')));

        $response = $this->getOperationResponse($operation, '201');
        self::assertEquals([
            'description' => 'Same class without context',
            'content' => [
                'application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/EntityThroughNameConverter2'],
                ],
            ],
        ], self::toArray($response));

        self::assertEquals([
            'type' => 'object',
            'required' => [
                'id',
                'name',
                'nested',
            ],
            'properties' => [
                'id' => [
                    'type' => 'integer',
                ],
                'name' => [
                    'type' => 'string',
                ],
                'nested' => [
                    '$ref' => '#/components/schemas/EntityThroughNameConverterNested2',
                ],
            ],
        ], self::toArray($this->getModel('EntityThroughNameConverter2')));

        self::assertEquals([
            'type' => 'object',
            'required' => [
                'someNestedId',
                'someNestedName',
            ],
            'properties' => [
                'someNestedId' => [
                    'type' => 'integer',
                ],
                'someNestedName' => [
                    'type' => 'string',
                ],
            ],
        ], self::toArray($this->getModel('EntityThroughNameConverterNested2')));
    }

    public function testArbitraryArrayModel(): void
    {
        $this->getOperation('/api/arbitrary_array', 'get');

        self::assertEquals([
            'required' => ['articles', 'bars'],
            'properties' => [
                'articles' => [
                    'type' => 'string',
                ],
                'bars' => [
                    'type' => 'array',
                    'items' => ['$ref' => '#/components/schemas/Bar'],
                ],
            ],
            'type' => 'object',
        ], self::toArray($this->getModel('Foo')));

        self::assertEquals([
            'required' => ['things', 'moreThings'],
            'properties' => [
                'things' => class_exists(LegacyType::class) ? [
                    'type' => 'array',
                    'items' => [],
                ] : [
                    'oneOf' => [
                        [
                            'type' => 'array',
                            'items' => [],
                        ],
                        [
                            'type' => 'object',
                            'additionalProperties' => [],
                        ],
                    ],
                ],
                'moreThings' => [
                    'type' => 'array',
                    'items' => [],
                ],
            ],
            'type' => 'object',
        ], LegacyNullable::upgrade(self::toArray($this->getModel('Bar'))));
    }

    public function testDictionaryModel(): void
    {
        $this->getOperation('/api/dictionary', 'get');
        self::assertEquals([
            'required' => ['options', 'compoundOptions', 'nestedCompoundOptions', 'modelOptions', 'listOptions', 'arrayOrDictOptions', 'integerOptions'],
            'properties' => [
                'options' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        'type' => 'string',
                    ],
                ],
                'compoundOptions' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        'oneOf' => class_exists(LegacyType::class) ? [
                            [
                                'type' => 'string',
                            ],
                            [
                                'type' => 'integer',
                            ],
                        ] : [
                            [
                                'type' => 'integer',
                            ],
                            [
                                'type' => 'string',
                            ],
                        ],
                    ],
                ],
                'nestedCompoundOptions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => [
                            'oneOf' => class_exists(LegacyType::class) ? [
                                [
                                    'type' => 'string',
                                ],
                                [
                                    'type' => 'integer',
                                ],
                            ] : [
                                [
                                    'type' => 'integer',
                                ],
                                [
                                    'type' => 'string',
                                ],
                            ],
                        ],
                    ],
                ],
                'modelOptions' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        '$ref' => '#/components/schemas/Foo',
                    ],
                ],
                'listOptions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'string',
                    ],
                ],
                'arrayOrDictOptions' => [
                    'oneOf' => [
                        [
                            'type' => 'array',
                            'items' => [
                                'type' => 'string',
                            ],
                        ],
                        [
                            'type' => 'object',
                            'additionalProperties' => [
                                'type' => 'string',
                            ],
                        ],
                    ],
                ],
                'integerOptions' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        'type' => 'integer',
                    ],
                ],
            ],
            'type' => 'object',
        ], self::toArray($this->getModel('Dictionary')));
    }

    public function testEntityWithFalsyDefaults(): void
    {
        $model = $this->getModel('EntityWithFalsyDefaults');

        self::assertObjectNotHasProperty('required', $model);

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'zero' => [
                    'type' => 'integer',
                    'default' => 0,
                ],
                'float' => [
                    'type' => 'number',
                    'format' => 'float',
                    'default' => 0.0,
                ],
                'empty' => [
                    'type' => 'string',
                    'default' => '',
                ],
                'false' => [
                    'type' => 'boolean',
                    'default' => false,
                ],
                'nullString' => [
                    'nullable' => true,
                    'type' => 'string',
                ],
                'array' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'string',
                    ],
                    'default' => [],
                ],
            ],
        ], self::toArray($model));
    }

    public function testRangeIntegers(): void
    {
        $expected = [
            'required' => ['rangeInt', 'minRangeInt', 'maxRangeInt'],
            'properties' => [
                'rangeInt' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 99,
                ],
                'minRangeInt' => [
                    'type' => 'integer',
                    'minimum' => 1,
                ],
                'maxRangeInt' => [
                    'type' => 'integer',
                    'maximum' => 99,
                ],
                'nullableRangeInt' => [
                    'type' => 'integer',
                    'nullable' => true,
                    'minimum' => 1,
                    'maximum' => 99,
                ],
            ],
            'type' => 'object',
        ];

        array_unshift($expected['required'], 'positiveInt', 'negativeInt');
        $expected['properties'] += [
            'positiveInt' => [
                'type' => 'integer',
                'minimum' => 1,
            ],
            'negativeInt' => [
                'type' => 'integer',
                'maximum' => -1,
            ],
        ];

        self::assertEquals($expected, self::toArray($this->getModel('RangeInteger')));
    }

    public function testSecuredApi(): void
    {
        $securitySchemes = $this->getOpenApiObject('secured')->components->securitySchemes;
        self::assertCount(2, (array) $securitySchemes);

        $basicAuthScheme = $securitySchemes->basicAuth;
        self::assertSame([
            'type' => 'http',
            'scheme' => 'basic',
        ], self::toArray($basicAuthScheme));

        $apiKeyAuthScheme = $securitySchemes->apiKeyAuth;
        self::assertSame([
            'type' => 'apiKey',
            'description' => 'API Key Authentication',
            'name' => 'X-API-Key',
            'in' => 'header',
        ], self::toArray($apiKeyAuthScheme));

        $operation = $this->getOperation('/secured/article/{id}', 'get', 'secured');

        self::assertSame([
            [
                'basicAuth' => [
                    'ROLE_USER',
                ],
            ],
            [
                'apiKeyAuth' => [
                    'ROLE_USER',
                ],
            ],
        ], self::toArray($operation->security));

        $operation = $this->getOperation('/secured/article', 'post', 'secured');

        self::assertSame([
            [
                'basicAuth' => [
                    'ROLE_USER',
                    'ROLE_ADMIN',
                ],
            ],
            [
                'apiKeyAuth' => [
                    'ROLE_USER',
                    'ROLE_ADMIN',
                ],
            ],
        ], self::toArray($operation->security));

        $operation = $this->getOperation('/secured/article/{id}', 'patch', 'secured');

        self::assertSame([
            [
                'basicAuth' => [
                    'ROLE_USER',
                    'ROLE_ADMIN',
                    'ROLE_UPDATE_ARTICLE',
                ],
            ],
            [
                'apiKeyAuth' => [
                    'ROLE_USER',
                    'ROLE_ADMIN',
                    'ROLE_UPDATE_ARTICLE',
                ],
            ],
        ], self::toArray($operation->security));
    }

    public function testModelInParameter(): void
    {
        $operation = $this->getOperation('/api/swagger/model-parameter', 'get');

        self::assertSame([
            'name' => 'user',
            'in' => 'query',
            'schema' => [
                '$ref' => '#/components/schemas/User2',
            ],
        ], self::toArray($this->getParameter($operation, 'user', 'query')));

        self::assertSame([
            'name' => 'list',
            'in' => 'query',
            'schema' => [
                'type' => 'array',
                'items' => [
                    '$ref' => '#/components/schemas/Article',
                ],
            ],
        ], self::toArray($this->getParameter($operation, 'list', 'query')));
    }
}
