# Porting NelmioApiDocBundle to the swagger-php 7 spec model

Status: design + implementation notes for the `feat/swagger-php-7-spec` branch.
Tracks nelmio/NelmioApiDocBundle#2848 ("Support swagger-php spec (v7) attributes").

## 1. Why

swagger-php 7 marks the whole *classic* model as `@deprecated since 7.0, removed in 8.0`:
`OpenApi\Annotations\*`, `OpenApi\Attributes\*`, `OpenApi\Generator`, `OpenApi\Analysis`,
`OpenApi\Context`, `OpenApi\Processors\*`, `OpenApi\Analysers\*`, `OpenApi\HybridBridge`,
`OpenApi\Serializer` and the `Builder\Mode` enum. The bundle is built on that model from end to
end: the document it builds is an `OpenApi\Annotations\OpenApi` tree, its describers mutate
`OpenApi\Annotations\*` objects, it reads controller/model attributes with
`AttributeAnnotationFactory`, it runs the classic processor pipeline through a `Generator`
subclass and serializes with `toJson()`/`toYaml()`.

Four classes of the bundle extend deprecated classes (Symfony's `DebugClassLoader` reports the
first three at runtime):

| Bundle class | Extends (deprecated) |
|---|---|
| `Attribute\Model` | `OpenApi\Attributes\Attachable` |
| `Attribute\Security` | `OpenApi\Annotations\AbstractAnnotation` |
| `Attribute\Operation` | `OpenApi\Annotations\Operation` |
| `OpenApiGenerator` | `OpenApi\Generator` |

When swagger-php 8 ships none of this exists any more, so the port is not optional; it only has a
deadline.

## 2. The swagger-php 7 spec model in one page

| Concept | Classic (deprecated) | Spec (target) |
|---|---|---|
| Attribute classes | `OpenApi\Attributes\*` / `OpenApi\Annotations\*` | `OpenApi\Spec\*` (plain public properties, `null` = unset, `Undefined::UNDEFINED` only for `description`/`summary`/`example`/`default`/`const`) |
| Document under construction | `Annotations\OpenApi` tree + `Analysis` | `OpenApi\Specification`: a flat container, one list per root type (`operations`, `pathItems`, `schemas`, `parameters`, `responses`, `tags`, ...) |
| Where something lives | `_context` (`Context`) | the attribute's reflector, plus free `getMeta()/setMeta()` |
| Reading attributes | `Analysers\AttributeAnnotationFactory` | `Utils\AttributeFactory::fromReflector()` (resolves siblings and parameter attributes) |
| Pipeline step | processor `callable(Analysis)` | augmenter `Utils\PipeInterface<Specification>` in groups `resolve`, `reduce`, `augment` |
| Orchestrator | `Generator` | `Builder` (+ `withSpecification()` contribution hooks) |
| Output | `toJson()` / `toYaml()` on the tree | `Compiler\OpenApi30Compiler`, `OpenApi31Compiler`, `OpenApi32Compiler` produce an array |
| Reading a document | n/a | `Parser` (OpenAPI 3.1 array/JSON/YAML into a `Specification`) |

Facts this design relies on, all checked against 7.11.0:

* A `Specification` filled entirely through `Builder::withSpecification()` (no sources, no
  reflectors) builds and compiles; nothing in the spec pipeline requires a reflector.
* `Builder::build()` defaults to the *hybrid* mode, which instantiates the classic `Generator`.
  `setMode()` and `Mode` are marked `@deprecated` but trigger no runtime deprecation, so the bundle
  calls `setMode(Mode::SPEC)` (the way 7.x runs the spec pipeline only) and drops the call with
  swagger-php 8.0, where the spec pipeline is the only one.
* Only the public API of swagger-php is used: protected members are not part of its contract and can
  change in any 7.x minor.
* `Spec\Schema\Ref extends Spec\Schema`, and `Schema::$ref`, `Response::$content`,
  `RequestBody::$content`, `Parameter::$schema`, `Property::$schema` and `MediaType::$schema` all
  accept a `Schema`. A `#[Model]` that *is* a `Schema\Ref` is therefore accepted everywhere the
  classic one was used.
* A spec `Property` is a wrapper (`property` name + `schema`), not a schema subclass.
* `Spec\Operation` carries `path` and `method`; the compiler groups operations into paths.

## 3. Target architecture

```
ApiDocGenerator::generate(): array
  └─ OpenApiBuilder (configures a swagger-php Builder, nothing is scanned)
        withSpecification(fn (Specification $specification) =>   (the one swagger-php assembles)
          ├─ ModelRegistry(Specification)
          ├─ DescriberInterface::describe(Specification)  (config, routes, attributes, security, ...)
          ├─ ModelRegister: replace every #[Model] by a $ref to a registered component
          └─ ModelRegistry::registerSchemas()             (model describers fill components.schemas)
        )
        augmenters = swagger-php defaults (tuned) + Nelmio augmenters + user augmenters
        compiler   = by `documentation.openapi` version (default stays 3.0.0)
        → compiled document array (what is cached and rendered)
```

### 3.1 Generator and pipeline

* `OpenApiGenerator extends Generator` is replaced by `OpenApiBuilder`, which configures an `OpenApi\Builder`.
  It keeps the "inject pipes with DI" role: `addAugmenter(PipeInterface|callable $augmenter,
  ?string $before = null)`.
* The classic processors used implicitly (merge JSON/XML content, build paths, augment
  parameters, ...) are replaced by swagger-php's default augmenters. Augmenters whose behaviour
  differs from classic in a way that changes the documents (e.g. `Cleanup`, which drops unused
  components, and `Tags`, which drops unused declared tags) are configured to behave like the
  classic pipeline did.
* `ApiDocGenerator::generate()` returns the compiled document array instead of an
  `Annotations\OpenApi`. The PSR-6 cache stores that array (it no longer has to serialize an
  object graph).
* `ApiDocGenerator` takes an `OpenApiBuilder` factory instead of a `Generator`: a `Builder` builds
  one document, so a fresh one is configured per `generate()` call. This also keeps long-running
  workers (FrankenPHP, RoadRunner) free of state leaking between generations.

### 3.2 Bundle attributes

* `Attribute\Model extends OpenApi\Spec\Schema\Ref`. The model class is stored as the ref value
  (exactly what a spec `Schema\Ref` to a class means); `groups`, `options`,
  `serializationContext` and `name` stay public properties. Since `Schema` already owns a public
  `$type` (the JSON type), the class is exposed through `Model::getType()` instead of a `$type`
  property. Usage stays the same: `content: new Model(type: User::class)`,
  `ref: new Model(...)`, `schema: new Model(...)`, `items: new Model(...)`.
* `Attribute\Security` becomes a plain PHP attribute (no swagger-php parent), read by the bundle
  itself. Same constructor (`name`, `scopes`).
* `Attribute\Operation extends OpenApi\Spec\Operation` (applies to every HTTP method of the route,
  as before).
* `Attribute\Areas` and `Attribute\Ignore` are unchanged.

### 3.3 The `#[Model]` reference mechanism

Classic: `ModelRegister` walked the `Analysis` and replaced `Schema::$ref` instances of `Model`,
expanded `Response/RequestBody` attachables into `JsonContent`/`XmlContent`, and wrapped models in
`Parameter` into a schema.

Spec: `ModelRegister` walks the `Specification` (operations, path items and every component
bucket, recursively through all public attribute-valued properties) and:

* a `Model` found as a `Schema`'s `ref` → `ref` becomes `#/components/schemas/<Name>`;
* a `Model` found as a schema (`Property::$schema`, `Parameter::$schema`, `Schema::$items`,
  `allOf/oneOf/anyOf` entries, `additionalProperties`, ...) is replaced by
  `new Schema(ref: '#/components/schemas/<Name>')`;
* a `Model` found as the schema of a `MediaType` without `mediaType` (what
  `content: new Model()` produces) is expanded into one `MediaType` per configured media type
  (`json` → `application/json`, `xml` → `application/xml`), as before;
* `Model` in a `Response`'s or `RequestBody`'s `ref` is still rejected with the same message.

Groups inherited from a parent model (`$parentGroups`) keep working as before.

### 3.4 `ModelRegistry`

Same responsibilities (naming, de-duplication, alternative names, recursive registration). It holds
the `Specification` instead of an `OpenApi` tree; components are `Spec\Schema` objects with
`component: <Name>` in `$specification->schemas`. Schema identity for de-duplication used
`json_encode()` of the classic annotation; it now uses `Util::fingerprint()`, a stable
normalisation of the public fields of the spec schema.

### 3.5 Describers

All describers keep their role; their signatures change from classic to spec types:

| Interface | Before | After |
|---|---|---|
| `DescriberInterface::describe()` | `OA\OpenApi $api` | `Specification $specification` |
| `RouteDescriberInterface::describe()` | `OA\OpenApi $api, Route, \ReflectionMethod` | `Specification $specification, Route, \ReflectionMethod` |
| `RouteArgumentDescriberInterface::describe()` | `ArgumentMetadata, OA\Operation` | `ArgumentMetadata, Spec\Operation` |
| `ModelDescriberInterface::describe()` | `Model, OA\Schema` | `Model, Spec\Schema` |
| `PropertyDescriberInterface::describe()` | `array $types, OA\Schema $property, array $context` | `array $types, Spec\Schema $property, array $context` |
| `TypeDescriberInterface::describe()` | `Type, OA\Schema, array $context` | `Type, Spec\Schema, array $context` |
| `SelfDescribingModelInterface::describe()` | `OA\Schema, Model` | `Spec\Schema, Model` |
| `OpenApiRenderer::render()` | `OA\OpenApi $spec, array $options` | `array $spec, array $options` |

Property and type describers receive the *schema of the property* (`Property::$schema`), so their
logic (set `type`, `format`, `items`, `ref`, `oneOf`, `nullable`, ...) stays the same, only
`Generator::UNDEFINED` checks become `null` checks.

Mapping per describer:

* `DefaultDescriber`, `ExternalDocDescriber` (the `documentation` config), `ApiPlatformDescriber`:
  the configured array is merged into the `Specification` through `OpenApiPhp\Util::merge()`,
  which deep-merges an OpenAPI array into spec attributes (same "overwrite or fill" semantics).
* `OpenApiPhpDescriber`: reads controller class and method attributes with
  `AttributeFactory::fromReflector()` (spec attributes), and Nelmio's own `#[Security]` and
  `#[Operation]`. Same merge rules as before (operation per supported HTTP method, root
  `Response`/`RequestBody`/`Parameter`/`ExternalDocumentation` merged into every operation of the
  route, `Tag`s registered globally, operationId generation unchanged).
* `RouteDescriber`, `RouteMetadataDescriber`, `PhpDocDescriber`, `FosRestDescriber`,
  `RouteArgumentDescriber` and the `Symfony*` argument describers: same logic on spec objects;
  information that was stored in the classic `_context` (e.g. MapQueryString/MapRequestPayload
  model references) is stored with `setMeta()`.
* Model describers (`ObjectModelDescriber`, `JMSModelDescriber`, `FormModelDescriber`,
  `BazingaHateoasModelDescriber`, `EnumModelDescriber`, `SelfDescribingModelDescriber`,
  `FallbackObjectModelDescriber`) and the annotation readers (`OpenApiAnnotationsReader`,
  `SymfonyConstraintAnnotationReader`, `PropertyPhpDocReader`, `ReflectionReader`): same logic on
  `Spec\Schema` and `Spec\Property`. User attributes on model classes/properties are read with
  `AttributeFactory::fromReflector()`.

### 3.6 Processors → augmenters

| Before | After |
|---|---|
| `Processor\NullablePropertyProcessor` | `Augmenter\NullablePropertyAugmenter` |
| `Processor\MapQueryStringProcessor` | `Augmenter\MapQueryStringAugmenter` |
| `Processor\MapRequestPayloadProcessor` | `Augmenter\MapRequestPayloadAugmenter` |
| tag `nelmio_api_doc.swagger.processor` (`callable(Analysis)`) | tag `nelmio_api_doc.augmenter` (`PipeInterface<Specification>` or `callable(Specification)`), same `priority`/`before` attributes |

A service still tagged `nelmio_api_doc.swagger.processor` makes the container compilation fail
with a message pointing at the new tag: silently ignoring it would change documents.

### 3.7 `OpenApiPhp\Util`

Kept as the toolbox of the describers, rewritten for spec objects:
`getOperation(Specification, path, method)`, `getTag()`, `getSchema(Specification, name)`,
`getProperty(Spec\Schema, name)`, `getOperationParameter()`, `getChild()`-style helpers,
`merge()` (OpenAPI array → spec attributes) and `modifyAnnotationValue()`. The `Context` helpers
(`createContext()`, `createWeakContext()`, `SetsContextTrait`) disappear.

### 3.8 Rendering and dumping

`RenderOpenApi` and the JSON/YAML/HTML renderers work on the compiled array:
JSON with `json_encode()`, YAML with `symfony/yaml` (same flags swagger-php uses), HTML passes the
array to Swagger UI / Redoc / Stoplight as before. Server overrides (`--server-url`, `server_url`
option) are applied to the array.

## 4. User-facing changes (new major, 6.0)

1. **swagger-php `^7.11` only.** Classic `OpenApi\Attributes\*`/`OpenApi\Annotations\*` are no
   longer read. Migration: run swagger-php's rector set on the code holding the attributes:

   ```
   vendor/bin/rector process src --config vendor/zircote/swagger-php/rector/set/classic-to-spec.php
   ```

   then replace Nelmio-specific spots the rector cannot know about (see below). To avoid silently
   losing documentation, the bundle throws a `LogicException` naming the class/method when it
   finds classic attributes on a described controller or model.
2. **`#[Model]`**: same constructor (the classic `$properties` array argument is removed); the
   class is read with `getType()`; inside spec attributes it goes where a schema goes:
   `new OA\Property(property: 'user', schema: new Model(type: User::class))`,
   `new OA\Response(response: 200, content: new Model(type: User::class))`.
3. **Extension points** change signature as listed in §3.5 (custom describers, model describers,
   property/type describers, self-describing models, renderers).
4. **Processors** become augmenters (§3.6).
5. **`ApiDocGenerator::generate()`** returns the compiled document (`array`) instead of
   `OpenApi\Annotations\OpenApi`.
6. Output: the same documents as before for the same (migrated) input. Every JSON fixture of the
   functional test suite is kept unchanged as the oracle; the PHP fixtures (controllers, entities)
   are migrated with the rector set plus the manual Nelmio steps, and the differences that remain
   are listed in §7.

## 5. swagger-php 5/6 support: dropped

Keeping 5/6 support means keeping the classic model as a second, complete implementation of every
describer, the registry, the reference mechanism and the renderers (85 of 115 source files), or
an abstraction layer over two document models that differ in structure (tree vs. flat
`Specification`, `Property extends Schema` vs. `Property` wrapping a `Schema`, `UNDEFINED` vs.
`null`). That is neither cheap nor testable with one test suite. The spec model also only became
non-beta in 7.0, and its integration seams (`withSpecification()`, `component:`, `Parser`) only
settled during 6.x/7.x.

So the port targets a new major of the bundle that requires `zircote/swagger-php: ^7.11` and
drops the classic path. The current major (5.x) stays the line for swagger-php 5/6 (and 7 in
classic/hybrid mode with deprecations).

## 6. Risks

* **Augmenter behaviour vs. classic processors**: the default augmenters were written for scanned
  attributes. They are mostly inert on reflector-less attributes, but `Cleanup`, `Tags`,
  `Merge`, `DefaultMediaType` and `OperationIds` act on everything. Mitigation: explicit pipeline
  configuration, functional fixtures as oracle.
* **Rector set coverage**: the rector set ships with swagger-php and "carries no
  backwards-compatibility promise of its own"; it cannot know Nelmio's `#[Model]` used as `ref:` on
  a `Property`. Mitigation: documented manual steps, runtime error on leftover classic attributes.
* **Third-party describers** (API Platform, FOSRest, JMS, Hateoas) and users' own describers must
  all move at once: this is the main cost of the major.
* **swagger-php 8 namespace move** (`OpenApi\Spec` → `OpenApi\Attributes`): one `use` line per
  file, but it will need another major (or aliases) of the bundle.
* **OpenAPI 3.1 input of `Parser`** for configuration merged from arrays: not used; the merge is
  done by the bundle's own `Util::merge()` to keep the classic semantics.

## 7. Plan and status

1. Design (this document).
2. Pipeline and the four classes extending deprecated classes: `OpenApiBuilder`, `ApiDocGenerator`,
   `Model`, `Security`, `Operation`, renderers, DI wiring.
3. `Util`, `ModelRegistry`, `ModelRegister`.
4. Describers (route, attribute, security, config, API Platform), route argument describers.
5. Model, property and type describers; annotation readers.
6. Processors → augmenters, DI tag.
7. Tests: unit tests on spec objects, functional fixtures migrated with the rector set, JSON
   fixtures unchanged.
8. Verification: full suite, PHPStan, PHP-CS-Fixer, no deprecated swagger-php class extended or
   instantiated by the bundle.

The status of each step and the differences found are recorded in the implementation notes below.

## 8. Implementation notes

All the steps of §7 are done on the branch. Notes on what the implementation had to settle:

* **Running the spec pipeline with the public `Builder` API only.** `OpenApiBuilder` configures, per build, a
  plain `OpenApi\Builder`: `setMode(Mode::SPEC)` (deprecated, no runtime notice, gone with 8.0) and a
  `withSpecification()` hook in which the describers write into the `Specification` swagger-php assembles
  (`OpenApiBuilder::build()` takes the describing callable; `ApiDocGenerator` passes its generation step). No
  source is scanned, so the swagger-php resolver and augmenters only see what the describers added (plus the
  user attributes they read, which keep their reflectors). The FrankenPHP guarantee holds: each build gets a
  fresh `Builder` and specification, and `ApiDocGenerator` keeps the document only once the build returns.
* **Adding to the specification**: new operations, path items, tags, schemas, security schemes and the
  attributes of the `documentation` configuration go through `Specification::add()`, which routes each
  attribute into its bucket and rejects what does not belong there. Existing ones are merged in place.
* **Default augmenters tuned to the classic output** (`OpenApiBuilder::configureAugmenters()`):
  `OperationIds` is removed (the bundle names operations after routes, as the classic `OperationId`
  processor was removed before), `Cleanup` is disabled (classic `CleanUnusedComponents` was opt-in; register
  `OpenApi\Augmenter\Cleanup` with the `nelmio_api_doc.augmenter` tag to enable it), `Tags` keeps every
  declared tag. `Types` runs as it is: a schema with properties or items and no type gets `type: object` or
  `type: array`, whether a user declared it or the bundle generated it (an output difference listed in
  `UPGRADE-6.0.md`).
* **Compilers**: swagger-php's own compilers, not subclassed. A request body on an operation whose method
  takes none (GET, HEAD, OPTIONS, TRACE) is dropped, with a warning, where the classic serializer kept it (an output
  difference listed in `UPGRADE-6.0.md`). An empty `paths` object is always written (`OpenApiBuilder` adds
  it to the compiled document).
* **Bundle augmenters** (`MapQueryString`, `MapRequestPayload`, `NullableProperty`) run in the `reduce`
  group, so that a user-registered `Cleanup` (also `reduce`) still runs after them, as
  `CleanUnusedComponents` ran after the classic processors.
* **Reading attributes**: `AttributeReader` uses an `OpenApi\Utils\AttributeFactory` through its public API
  (`fromReflector()`, `resetTranslators()`, `withTranslators()`). For a route's controller method, a
  translator (`OpenApiPhp\RouteOperationTranslator`, adapted from nelmio/NelmioApiDocBundle#2849) gives the
  attributes the operation of the route: the one declared on the method (completed with the route's path and
  methods, dropped when it is another route's), or one added for the route's path and methods. The method and
  parameter attributes then nest into it the normal way, and swagger-php's `OperationMethodsTranslator`
  splits it per HTTP method. The describer merges each operation into the route's. It throws when it finds a
  classic attribute.
* **Merging** (`Util::mergeAttribute()`): a field is unset when it holds its declared default (`null`, or
  `Undefined::UNDEFINED` for `description`, `example`, `default`, `const`, ...), so an explicit `null`
  default or an explicit empty `security: []` survive a merge, as they did in the classic model.
* **`Model::$name`** is not `readonly`: swagger-php copies attributes it fans out to several operations
  (`fan: Fan::All`), and the copy writes every property.

Verification (swagger-php 7.11.0, PHP 8.5, Symfony 8.2):

* test suite: 455 tests, 1 failure, 23 skipped. The failure (`ControllerTest` "Custom model names", order of
  a `required` list) also fails on upstream 5.x with the same dependencies (449 tests, 1 failure, 23
  skipped); the 23 skipped tests need `symfony/property-info`'s legacy `Type`, absent from Symfony 8.
* the JSON fixtures of `ControllerTest` are unchanged except `JmsOptOutController.json`, where the rector set
  changed the user code (`type: 'date'` became `type: 'string', format: 'date'`).
* PHPStan: no error that upstream 5.x does not also report with the same dependencies.
* with `Symfony\Component\ErrorHandler\DebugClassLoader` enabled, loading every class of `src/` and
  generating the documents of the functional test kernel triggers no deprecation and loads no classic
  swagger-php class (`OpenApi\Annotations\*`, `OpenApi\Attributes\*`, `Generator`, `Analysis`,
  `Context`, `HybridBridge`, ...). The same check on upstream 5.x reports the four classes of §1.

Left to do:

* the `.rst` documentation (`docs/`) still shows classic `OpenApi\Attributes` examples;
* the `CHANGELOG.md` entry and the `5.x`/`6.x` branch alias decision belong to the release.
