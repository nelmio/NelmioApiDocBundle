# Upgrading From 5.x To 6.0

6.0 moves the bundle from the swagger-php *classic* model (`OpenApi\Annotations`, `OpenApi\Attributes`,
`OpenApi\Generator`, processors), deprecated since swagger-php 7.0 and removed in 8.0, to the swagger-php
*spec* model (`OpenApi\Spec`, `OpenApi\Specification`, augmenters, compilers). See
[docs/swagger-php-7-spec-migration.md](docs/swagger-php-7-spec-migration.md) for the design.

## BC BREAK: swagger-php `^7.11` is required

swagger-php 5 and 6 are no longer supported. Stay on 5.x of the bundle for them.

## BC BREAK: swagger-php classic attributes are not read anymore

Attributes from `OpenApi\Attributes` on controllers and models are rejected with a `LogicException` naming
the class or method (they would otherwise be silently ignored). Migrate them to `OpenApi\Spec` with the rector
set shipped with swagger-php:

```bash
composer require --dev rector/rector
vendor/bin/rector process src --config vendor/zircote/swagger-php/rector/set/classic-to-spec.php
```

The rector set does not know the bundle's attributes; fix these spots by hand:

- `#[Operation([...])]` (array of properties): use named arguments, `#[Operation(responses: [...])]`.
- `new Model(['type' => User::class])` (array of properties): use `new Model(type: User::class)`.
- A `#[Model]` given as the `content` of an `OA\Parameter`: use `schema: new Model(...)`.

Other changes in the output of the rector set are swagger-php's, for instance `type: 'date'` becomes
`type: 'string', format: 'date'`.

## BC BREAK: `#[Model]`

`Nelmio\ApiDocBundle\Attribute\Model` is now an `OpenApi\Spec\Schema\Ref`, so it goes wherever a schema goes:

```php
#[OA\Response(response: 200, description: 'The user', content: new Model(type: User::class))]
#[OA\Property(property: 'author', schema: new Model(type: User::class, groups: ['light']))]
new OA\Schema(type: 'array', items: new Model(type: User::class))
```

- The first constructor argument (`array $properties`) is removed.
- The model class is read with `Model::getType()` (the `$type` property of a schema is its JSON type).
- `attachables: [new Model(...)]` on a response, a request body or a parameter keeps working.

## BC BREAK: `#[Security]` and `#[Operation]`

- `Nelmio\ApiDocBundle\Attribute\Security` no longer extends a swagger-php class.
- `Nelmio\ApiDocBundle\Attribute\Operation` extends `OpenApi\Spec\Operation`.

## BC BREAK: extension points take spec types

| Interface | 5.x | 6.0 |
|---|---|---|
| `DescriberInterface::describe()` | `OpenApi\Annotations\OpenApi $api` | `OpenApi\Specification $specification` |
| `RouteDescriberInterface::describe()` | `OpenApi\Annotations\OpenApi $api, Route, \ReflectionMethod` | `OpenApi\Specification $specification, Route, \ReflectionMethod` |
| `RouteArgumentDescriberInterface::describe()` | `ArgumentMetadata, OpenApi\Annotations\Operation` | `ArgumentMetadata, OpenApi\Spec\Operation` |
| `ModelDescriberInterface::describe()` | `Model, OpenApi\Annotations\Schema` | `Model, OpenApi\Spec\Schema` |
| `PropertyDescriberInterface::describe()` | `array, OpenApi\Annotations\Schema, array` | `array, OpenApi\Spec\Schema, array` |
| `TypeDescriberInterface::describe()` | `Type, OpenApi\Annotations\Schema, array` | `Type, OpenApi\Spec\Schema, array` |
| `SelfDescribingModelInterface::describe()` | `OpenApi\Annotations\Schema, Model` | `OpenApi\Spec\Schema, Model` |
| `OpenApiRenderer::render()` | `OpenApi\Annotations\OpenApi $spec, array` | `array $spec, array` |

Unset fields are `null` (or `OpenApi\Undefined::UNDEFINED` for `description`, `example`, `default`, `const`),
not `Generator::UNDEFINED`. A property is an `OpenApi\Spec\Property` holding a schema: property and type
describers receive the property's schema. `Nelmio\ApiDocBundle\OpenApiPhp\Util` has helpers for the common
lookups (`getOperation()`, `getSchema()`, `getProperty()`, `getPropertySchema()`, `getOperationParameter()`,
`getMediaType()`, `merge()`, ...). The `Context` helpers (`Util::createContext()`, `Util::createWeakContext()`,
`SetsContextTrait`) are removed: store data on attributes with `setMeta()`/`getMeta()`.

## BC BREAK: processors are replaced by augmenters

- The `nelmio_api_doc.swagger.processor` tag is replaced by `nelmio_api_doc.augmenter` (same `priority` and
  `before` attributes). A service still tagged `nelmio_api_doc.swagger.processor` makes the container
  compilation fail.
- An augmenter is an `OpenApi\Utils\PipeInterface` (or a `callable`) receiving the `OpenApi\Specification`.
- `Nelmio\ApiDocBundle\Processor\*` are now `Nelmio\ApiDocBundle\Augmenter\*Augmenter`.
- `Nelmio\ApiDocBundle\OpenApiGenerator` (service `nelmio_api_doc.open_api.generator`) is replaced by
  `Nelmio\ApiDocBundle\OpenApiBuilder` (service `nelmio_api_doc.open_api.builder`).
- Instead of `OpenApi\Processors\CleanUnusedComponents`, register `OpenApi\Augmenter\Cleanup` with the tag.

## BC BREAK: `ApiDocGenerator::generate()` returns an array

It returns the compiled OpenAPI document (`array<string, mixed>`) instead of an
`OpenApi\Annotations\OpenApi` object. The cache stores that array: clear the cache when upgrading.
The 5th constructor argument is an `?OpenApiBuilder` instead of a `?Generator`.

## Output differences

The documents are the same for the same (migrated) input, with these exceptions:

- the 3.0 compiler logs `Document is missing paths` when no route is documented (the document still has
  an empty `paths`);
- schemas get the type swagger-php infers (`type: object` for a schema with properties, `type: array` for
  one with items) when they have none, whether declared with swagger-php attributes or generated by the
  bundle (for instance the `_links` and `_embedded` schemas of BazingaHateoasBundle models);
- a swagger-php attribute on a parameter of a model's method (a virtual property) is not ignored anymore:
  it nests into the method's attributes as swagger-php does, and an attribute with nothing to nest into
  fails with an `OpenApi\OpenApiException`;
- an `#[OA\Property(required: ...)]` flag is honoured;
- when a swagger-php attribute is merged into a generated schema, lists (`enum`, `required`, ...) are
  merged into a list of unique values instead of keeping the generated one;
- a tag declared twice (configuration and attribute) is merged into one tag instead of being listed twice.
- a request body on an operation whose HTTP method takes none (`GET`, `HEAD`, `OPTIONS`, `TRACE`) is not
  written anymore, and swagger-php logs a warning; move it to an operation
  that accepts one, or describe the input as parameters.
