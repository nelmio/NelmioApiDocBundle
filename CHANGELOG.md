# CHANGELOG

## 6.0.0 (unreleased)


### ⚠ BREAKING CHANGES

* require `zircote/swagger-php` `^7.11` and build the document with its spec pipeline (`OpenApi\Spec`, `OpenApi\Specification`, augmenters, compilers) instead of the classic model deprecated by swagger-php 7.0 (`OpenApi\Annotations`, `OpenApi\Attributes`, `OpenApi\Generator`, processors). See [UPGRADE-6.0.md](UPGRADE-6.0.md).
* classic `OpenApi\Attributes` on controllers and models are rejected with an exception; migrate them to `OpenApi\Spec` with swagger-php's `classic-to-spec` rector set.
* `#[Model]` is an `OpenApi\Spec\Schema\Ref` (its class is read with `getType()`, the `$properties` constructor argument is removed); `#[Security]` no longer extends a swagger-php class and `#[Operation]` extends `OpenApi\Spec\Operation`.
* the describer, route describer, route argument describer, model describer, property describer, type describer, self-describing model and renderer interfaces take spec types (`OpenApi\Specification`, `OpenApi\Spec\Schema`, `OpenApi\Spec\Operation`, compiled `array`).
* processors (tag `nelmio_api_doc.swagger.processor`) are replaced by augmenters (tag `nelmio_api_doc.augmenter`); `OpenApiGenerator` is replaced by `OpenApiBuilder` (service `nelmio_api_doc.open_api.builder`).
* `ApiDocGenerator::generate()` returns the compiled document as an array.
* a request body on an operation whose HTTP method takes none (`GET`, `HEAD`, ...) is not written anymore, as swagger-php's compilers do.


### Features

* support the swagger-php 7 spec attributes (`OpenApi\Spec\*`) on controllers and models ([#2848](https://github.com/nelmio/NelmioApiDocBundle/issues/2848))
* no swagger-php class deprecated in 7.0 is extended or instantiated by the bundle, and only the public swagger-php API is used (the spec pipeline is selected with `Builder::setMode(Mode::SPEC)`, deprecated without a runtime notice)

## [5.14.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.13.2...v5.14.0) (2026-11-17)


### Features

* **deps:** drop unmaintained Symfony 7.2 & 7.3 ([#2781](https://github.com/nelmio/NelmioApiDocBundle/issues/2781)) ([61ceb4a](https://github.com/nelmio/NelmioApiDocBundle/commit/61ceb4a9700eae65fc7af161019871ecd0370364))


### Bug Fixes

* only set date-time format when no format is defined ([#2854](https://github.com/nelmio/NelmioApiDocBundle/issues/2854)) ([ad95c55](https://github.com/nelmio/NelmioApiDocBundle/commit/ad95c55f66eb1e1a1cfe0a9c5b2de439a8ee30dc))
* validate model attributes against the configured OpenAPI version ([#2858](https://github.com/nelmio/NelmioApiDocBundle/issues/2858)) ([29816ad](https://github.com/nelmio/NelmioApiDocBundle/commit/29816ad866c403d551139df95f48928a6e2ad8cf))


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.75.1 to 1.78.0 in /utils ([#2860](https://github.com/nelmio/NelmioApiDocBundle/issues/2860)) ([1d314e5](https://github.com/nelmio/NelmioApiDocBundle/commit/1d314e59813fc65bbdef5b5f3e7cc738a0ea4e0e))
* **deps:** bump fast-xml-parser from 5.11.1 to 5.12.0 in /utils ([#2857](https://github.com/nelmio/NelmioApiDocBundle/issues/2857)) ([b1646d5](https://github.com/nelmio/NelmioApiDocBundle/commit/b1646d5a436a0fdf1d0b408f0cde2034bef8f10b))
* **deps:** bump swagger-ui-dist from 5.34.0 to 5.34.1 in /utils ([#2856](https://github.com/nelmio/NelmioApiDocBundle/issues/2856)) ([5196b2d](https://github.com/nelmio/NelmioApiDocBundle/commit/5196b2de22cc5cf306ee73d80c9adcca77aeae12))

## [5.13.2](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.13.1...v5.13.2) (2026-10-30)


### Bug Fixes

* abstract Choice callback handling during schema generation ([#2839](https://github.com/nelmio/NelmioApiDocBundle/issues/2839)) ([d78b900](https://github.com/nelmio/NelmioApiDocBundle/commit/d78b900995e30a77942f651f5bd88729638a57c0))


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.72.2 to 1.75.1 in /utils ([#2840](https://github.com/nelmio/NelmioApiDocBundle/issues/2840)) ([9bafe99](https://github.com/nelmio/NelmioApiDocBundle/commit/9bafe99f30f3d21bec9b6c98138d1679a22a3527))
* **deps:** bump @stoplight/elements from 9.0.25 to 9.0.29 in /utils ([#2841](https://github.com/nelmio/NelmioApiDocBundle/issues/2841)) ([5ae79ff](https://github.com/nelmio/NelmioApiDocBundle/commit/5ae79ff679465ec47ab03f3bd1b53e5b1de83708))
* **deps:** bump dompurify from 3.4.16 to 3.4.17 in /utils ([#2846](https://github.com/nelmio/NelmioApiDocBundle/issues/2846)) ([36f6849](https://github.com/nelmio/NelmioApiDocBundle/commit/36f684908a6a1800454975fc296e3014bf9af69e))
* **deps:** bump source-map-js from 1.2.1 to 1.2.2 in /utils ([#2832](https://github.com/nelmio/NelmioApiDocBundle/issues/2832)) ([dd17e7a](https://github.com/nelmio/NelmioApiDocBundle/commit/dd17e7a407906bb092d01bd228734d05ab7e5937))
* **deps:** bump swagger-ui-dist from 5.33.0 to 5.34.0 in /utils ([#2843](https://github.com/nelmio/NelmioApiDocBundle/issues/2843)) ([105cd75](https://github.com/nelmio/NelmioApiDocBundle/commit/105cd75e533809d8383ad888874079bced6262c3))
* support zircote/swagger-php ^7.0 ([#2847](https://github.com/nelmio/NelmioApiDocBundle/issues/2847)) ([7dc8bb7](https://github.com/nelmio/NelmioApiDocBundle/commit/7dc8bb7033764b43526f118eef666ec9f98b69dc))

## [5.13.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.13.0...v5.13.1) (2026-10-05)


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.72.1 to 1.72.2 in /utils ([#2824](https://github.com/nelmio/NelmioApiDocBundle/issues/2824)) ([1eb732a](https://github.com/nelmio/NelmioApiDocBundle/commit/1eb732a5dd5e5a35fc5aeffcad7ee60e7242c174))
* **deps:** bump redoc from 2.5.3 to 2.5.4 in /utils ([#2813](https://github.com/nelmio/NelmioApiDocBundle/issues/2813)) ([435b20a](https://github.com/nelmio/NelmioApiDocBundle/commit/435b20a1068b668414f4bbbbb370dc8150065b5d))

## [5.13.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.12.2...v5.13.0) (2026-10-02)


### Features

* **symfony-constraints:** describe `#[Assert\Choice]` with `match: false` as an exclusion ([#2821](https://github.com/nelmio/NelmioApiDocBundle/issues/2821)) ([2246cb2](https://github.com/nelmio/NelmioApiDocBundle/commit/2246cb22e8dd4c19b8f10fa210c9299b125a27df))


### Bug Fixes

* Allow manual overwriting of UnionTypes ([#2815](https://github.com/nelmio/NelmioApiDocBundle/issues/2815)) ([48d1f53](https://github.com/nelmio/NelmioApiDocBundle/commit/48d1f5388413c31283644722dffa601e9b1249ec))
* fall back to the bound of unresolved template types ([#2818](https://github.com/nelmio/NelmioApiDocBundle/issues/2818)) ([45e84f0](https://github.com/nelmio/NelmioApiDocBundle/commit/45e84f04c0aacb3a52f92b86fcfb40d196920697))


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.68.0 to 1.72.1 in /utils ([#2819](https://github.com/nelmio/NelmioApiDocBundle/issues/2819)) ([36d83f7](https://github.com/nelmio/NelmioApiDocBundle/commit/36d83f7022c2b2d883de7619cb28c7a7f47ba515))
* **deps:** bump dompurify from 3.4.14 to 3.4.16 in /utils ([#2823](https://github.com/nelmio/NelmioApiDocBundle/issues/2823)) ([6a227c7](https://github.com/nelmio/NelmioApiDocBundle/commit/6a227c7cf51e6c4fa85ee0e9e8d2726d77402745))
* **deps:** bump swagger-ui-dist from 5.32.15 to 5.33.0 in /utils ([#2820](https://github.com/nelmio/NelmioApiDocBundle/issues/2820)) ([ca8b81c](https://github.com/nelmio/NelmioApiDocBundle/commit/ca8b81c892169c2b75325d722d714ca6dac28a85))

## [5.12.2](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.12.1...v5.12.2) (2026-09-14)


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.67.0 to 1.68.0 in /utils ([#2807](https://github.com/nelmio/NelmioApiDocBundle/issues/2807)) ([57b7c61](https://github.com/nelmio/NelmioApiDocBundle/commit/57b7c61529e3afdfb858a2f67b4e57c589ab1b51))
* **deps:** bump swagger-ui-dist from 5.32.14 to 5.32.15 in /utils ([#2806](https://github.com/nelmio/NelmioApiDocBundle/issues/2806)) ([96dac33](https://github.com/nelmio/NelmioApiDocBundle/commit/96dac33399bd5ab43bea3adf2d97e5cbc4a5bd38))

## [5.12.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.12.0...v5.12.1) (2026-09-07)


### Bug Fixes

* **model-registry:** reserve generated schema names against nested registrations ([#2800](https://github.com/nelmio/NelmioApiDocBundle/issues/2800)) ([3275a03](https://github.com/nelmio/NelmioApiDocBundle/commit/3275a03be706833aa61b7dbd7264a327f9261d40))


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.66.1 to 1.67.0 in /utils ([#2795](https://github.com/nelmio/NelmioApiDocBundle/issues/2795)) ([32bdb0a](https://github.com/nelmio/NelmioApiDocBundle/commit/32bdb0aa56db93d4c5307b048f54ff082ab7fb71))
* **deps:** bump @stoplight/elements from 9.0.24 to 9.0.25 in /utils ([9066109](https://github.com/nelmio/NelmioApiDocBundle/commit/9066109dc3a2f712668be42cacaa4dfdc73db75d))

## [5.12.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.11.1...v5.12.0) (2026-09-03)


### Features

* pass #[Context] attribute data to property describers ([#2722](https://github.com/nelmio/NelmioApiDocBundle/issues/2722)) ([f868135](https://github.com/nelmio/NelmioApiDocBundle/commit/f86813575f4e7a0ff98ba2ed487afd1ff41f5091))
* **type-describer:** add stoppable type describer support ([#2793](https://github.com/nelmio/NelmioApiDocBundle/issues/2793)) ([ee12d2f](https://github.com/nelmio/NelmioApiDocBundle/commit/ee12d2fd16f06108c891d9114cce8bca50ea9e35))


### Bug Fixes

* **#2790:** ReflectionReader only substitutes prefixes on methods ([#2791](https://github.com/nelmio/NelmioApiDocBundle/issues/2791)) ([f0f2b01](https://github.com/nelmio/NelmioApiDocBundle/commit/f0f2b01ae665d596811e9c4c571b468f74f030a9))
* **type-describer:** register autoconfiguration for `TypeDescriberInterface` ([ee12d2f](https://github.com/nelmio/NelmioApiDocBundle/commit/ee12d2fd16f06108c891d9114cce8bca50ea9e35))

## [5.11.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.11.0...v5.11.1) (2026-08-12)


### Bug Fixes

* harden OpenAPI generation for FrankenPHP / long-lived workers ([#2772](https://github.com/nelmio/NelmioApiDocBundle/issues/2772)) ([7b8ab07](https://github.com/nelmio/NelmioApiDocBundle/commit/7b8ab074d6a01308d96eeebeeb3d682dedadcdd0))

## [5.11.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.10.3...v5.11.0) (2026-08-03)


### Features

* Add support for the query http method ([#2732](https://github.com/nelmio/NelmioApiDocBundle/issues/2732)) ([a46818f](https://github.com/nelmio/NelmioApiDocBundle/commit/a46818fde0f4351c4628580c909c6e80f9aac852))


### Bug Fixes

* **deps:** require zircote/swagger-php &gt;= 5.7.8 for the query method ([#2782](https://github.com/nelmio/NelmioApiDocBundle/issues/2782)) ([1eef066](https://github.com/nelmio/NelmioApiDocBundle/commit/1eef066c3d3b2abd4b491f0dc8ffa357d45b186f))


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.57.5 to 1.62.5 in /utils ([#2769](https://github.com/nelmio/NelmioApiDocBundle/issues/2769)) ([cabb52e](https://github.com/nelmio/NelmioApiDocBundle/commit/cabb52e8406aba7cc93f82a568fa11215ad283ad))
* **deps:** bump @scalar/api-reference from 1.62.5 to 1.64.0 in /utils ([#2780](https://github.com/nelmio/NelmioApiDocBundle/issues/2780)) ([e2b085c](https://github.com/nelmio/NelmioApiDocBundle/commit/e2b085c7abbe83c10492c6fc8dc990fc44ee4fb0))
* **deps:** bump @stoplight/elements from 9.0.21 to 9.0.24 in /utils ([#2774](https://github.com/nelmio/NelmioApiDocBundle/issues/2774)) ([c8f3e4e](https://github.com/nelmio/NelmioApiDocBundle/commit/c8f3e4ec890f7ee3ece122926ae936a5df6f72f5))
* **deps:** bump swagger-ui-dist from 5.32.6 to 5.32.11 in /utils ([#2777](https://github.com/nelmio/NelmioApiDocBundle/issues/2777)) ([9654f06](https://github.com/nelmio/NelmioApiDocBundle/commit/9654f06889e7683a74dffdd21f0048b920894a90))

## [5.10.3](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.10.2...v5.10.3) (2026-06-01)


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.55.3 to 1.57.5 in /utils ([#2746](https://github.com/nelmio/NelmioApiDocBundle/issues/2746)) ([8ea5151](https://github.com/nelmio/NelmioApiDocBundle/commit/8ea51517088be6e1e96cf284be03c2e95e1ecd49))
* **deps:** bump @stoplight/elements from 9.0.19 to 9.0.21 in /utils ([#2751](https://github.com/nelmio/NelmioApiDocBundle/issues/2751)) ([935888a](https://github.com/nelmio/NelmioApiDocBundle/commit/935888a6e9e006d746dbaec7f52dd49cd6d5dbed))
* **deps:** bump redoc from 2.5.2 to 2.5.3 in /utils ([#2750](https://github.com/nelmio/NelmioApiDocBundle/issues/2750)) ([2c13846](https://github.com/nelmio/NelmioApiDocBundle/commit/2c13846cb4c504b2eb0a993241d6971c3c027a65))
* **deps:** bump swagger-ui-dist from 5.32.5 to 5.32.6 in /utils ([#2744](https://github.com/nelmio/NelmioApiDocBundle/issues/2744)) ([983cfde](https://github.com/nelmio/NelmioApiDocBundle/commit/983cfde917ff917748fc75682267a45a7f4d2e08))

## [5.10.2](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.10.1...v5.10.2) (2026-05-08)


### Bug Fixes

* **config:** root vendor extensions get ignored ([#2739](https://github.com/nelmio/NelmioApiDocBundle/issues/2739)) ([b80b612](https://github.com/nelmio/NelmioApiDocBundle/commit/b80b612d5b03058a260ffb640e0afb9844e1e9d2))

## [5.10.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.10.0...v5.10.1) (2026-05-08)


### Miscellaneous Chores

* **deps:** bump @scalar/api-reference from 1.52.0 to 1.52.1 in /utils ([#2723](https://github.com/nelmio/NelmioApiDocBundle/issues/2723)) ([5522bd9](https://github.com/nelmio/NelmioApiDocBundle/commit/5522bd9c64cc897ff71a88c246a61c97dc1a0ebb))
* **deps:** bump @scalar/api-reference from 1.52.1 to 1.55.3 in /utils ([#2737](https://github.com/nelmio/NelmioApiDocBundle/issues/2737)) ([f00777b](https://github.com/nelmio/NelmioApiDocBundle/commit/f00777b13b55790faf7cb0bac7f004679f4234cb))
* **deps:** bump @stoplight/elements from 9.0.16 to 9.0.19 in /utils ([#2731](https://github.com/nelmio/NelmioApiDocBundle/issues/2731)) ([19142fb](https://github.com/nelmio/NelmioApiDocBundle/commit/19142fbb3a5b484ebc3d3ded7ef9777b74a108e4))
* **deps:** bump swagger-ui-dist from 5.32.1 to 5.32.2 in /utils ([#2724](https://github.com/nelmio/NelmioApiDocBundle/issues/2724)) ([076b2a0](https://github.com/nelmio/NelmioApiDocBundle/commit/076b2a07f29d03d9c7cf266edc6ab76b1d6519a3))
* **deps:** bump swagger-ui-dist from 5.32.2 to 5.32.5 in /utils ([#2738](https://github.com/nelmio/NelmioApiDocBundle/issues/2738)) ([13d09d4](https://github.com/nelmio/NelmioApiDocBundle/commit/13d09d4783b922a599b51a7a1e21f2278d479f1c))

## [5.10.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.9.5...v5.10.0) (2026-04-10)


### Features

* add support for Scalar UI ([#2711](https://github.com/nelmio/NelmioApiDocBundle/issues/2711)) ([3c80aa6](https://github.com/nelmio/NelmioApiDocBundle/commit/3c80aa6a253d6cf0f5b1405f4b3734d2e0cd0d3d))


### Bug Fixes

* exclude BackedEnum from TranslatablePropertyDescriber ([#2692](https://github.com/nelmio/NelmioApiDocBundle/issues/2692)) ([2c40b2e](https://github.com/nelmio/NelmioApiDocBundle/commit/2c40b2e182ba0c03417cc27c20e3229342671d12)), closes [#2507](https://github.com/nelmio/NelmioApiDocBundle/issues/2507)
* **phpstan:** apply phpstan fixes ([#2721](https://github.com/nelmio/NelmioApiDocBundle/issues/2721)) ([3cbe708](https://github.com/nelmio/NelmioApiDocBundle/commit/3cbe70805aaa589f282a550529f87c1ba5568f7c))
* prevent nullable from triggering oneOf wrapping in JMSModelDescriber ([#2693](https://github.com/nelmio/NelmioApiDocBundle/issues/2693)) ([7167809](https://github.com/nelmio/NelmioApiDocBundle/commit/716780994ebc0d39a0e2a721c67661025e877c0f)), closes [#2565](https://github.com/nelmio/NelmioApiDocBundle/issues/2565)
* use FQCN as deduplication key to prevent model merge across namespaces ([#2694](https://github.com/nelmio/NelmioApiDocBundle/issues/2694)) ([25e8b98](https://github.com/nelmio/NelmioApiDocBundle/commit/25e8b9825299d7054a34fe3e5fb320410e084810))


### Miscellaneous Chores

* **deps:** bump swagger-ui-dist from 5.32.0 to 5.32.1 in /utils ([#2712](https://github.com/nelmio/NelmioApiDocBundle/issues/2712)) ([b5d5e1f](https://github.com/nelmio/NelmioApiDocBundle/commit/b5d5e1f6c1dbc89beb8c0e1d0ca9366140d33fb9))
* support zircote/swagger-php ^6.0 ([#2717](https://github.com/nelmio/NelmioApiDocBundle/issues/2717)) ([3add4a7](https://github.com/nelmio/NelmioApiDocBundle/commit/3add4a7dfa18b97ce341b8f4129b4eb987aa617f))
* **ui:** update scalar & stoplight files ([#2719](https://github.com/nelmio/NelmioApiDocBundle/issues/2719)) ([94d113b](https://github.com/nelmio/NelmioApiDocBundle/commit/94d113b15c26234c17d4a6499096f3242ece581e))

## [5.9.5](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.9.4...v5.9.5) (2026-03-04)


### Miscellaneous Chores

* **deps:** bump @stoplight/elements from 9.0.15 to 9.0.16 in /utils ([#2702](https://github.com/nelmio/NelmioApiDocBundle/issues/2702)) ([ff5783b](https://github.com/nelmio/NelmioApiDocBundle/commit/ff5783b5276a25d6a58e7d0b1f4beb4c69754936))
* **deps:** bump swagger-ui-dist from 5.31.0 to 5.32.0 in /utils ([#2703](https://github.com/nelmio/NelmioApiDocBundle/issues/2703)) ([3d64d5b](https://github.com/nelmio/NelmioApiDocBundle/commit/3d64d5b4e4eae0044917591fe80ea19377b7feb4))

## [5.9.4](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.9.3...v5.9.4) (2026-02-20)


### Bug Fixes

* `#[MapRequestPayload]` & `#[MapUploadedFile]` combined on same route ([#2689](https://github.com/nelmio/NelmioApiDocBundle/issues/2689)) ([4ff48e7](https://github.com/nelmio/NelmioApiDocBundle/commit/4ff48e75958072feffe62a271cf8d0930602c909))
* Choice(multiple: true) warning with string[] and type_info ([#2690](https://github.com/nelmio/NelmioApiDocBundle/issues/2690)) ([1c608db](https://github.com/nelmio/NelmioApiDocBundle/commit/1c608dbba2eb9b9d107575bd611d6b1180b0aa67))
* Count constraint uses minProperties/maxProperties for maps ([#2688](https://github.com/nelmio/NelmioApiDocBundle/issues/2688)) ([e8196ef](https://github.com/nelmio/NelmioApiDocBundle/commit/e8196efc04a8a38cd19e6965c907691cf56a05dc))
* LegacyType deprecation warning in Configuration ([#2687](https://github.com/nelmio/NelmioApiDocBundle/issues/2687)) ([3c06392](https://github.com/nelmio/NelmioApiDocBundle/commit/3c06392601f939d0f3e859b5ca7d44bcc9728d91))

## [5.9.3](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.9.2...v5.9.3) (2026-02-04)


### Bug Fixes

* **composer:** conflict for symfony/property-info versions ([#2685](https://github.com/nelmio/NelmioApiDocBundle/issues/2685)) ([d9f7213](https://github.com/nelmio/NelmioApiDocBundle/commit/d9f7213b23c13cb0e0ab6dc7f87db84feb8ac5fb))


### Miscellaneous Chores

* **deps:** bump @stoplight/elements from 9.0.13 to 9.0.15 in /utils ([#2676](https://github.com/nelmio/NelmioApiDocBundle/issues/2676)) ([19c2ab5](https://github.com/nelmio/NelmioApiDocBundle/commit/19c2ab5c6ba321c1a6983ec80b8958ec2e572abc))
* **gitattributes:** exclude dev configs ([#2683](https://github.com/nelmio/NelmioApiDocBundle/issues/2683)) ([65dfa87](https://github.com/nelmio/NelmioApiDocBundle/commit/65dfa874ce520119e7b8dd9bcb0b8f405ec8e015))

## [5.9.2](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.9.1...v5.9.2) (2026-01-08)


### Bug Fixes

* **config:** set `type_info` default correctly in Symfony 8 ([#2670](https://github.com/nelmio/NelmioApiDocBundle/issues/2670)) ([3e65701](https://github.com/nelmio/NelmioApiDocBundle/commit/3e65701a5a38279c8b65d062878cdb57354d675d))

## [5.9.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.9.0...v5.9.1) (2026-01-08)


### Bug Fixes

* **swagger-ui:** dark mode ui background color ([#2665](https://github.com/nelmio/NelmioApiDocBundle/issues/2665)) ([0303e94](https://github.com/nelmio/NelmioApiDocBundle/commit/0303e941ca97ea0a7d080402d8f127cd4bf0050b))


### Miscellaneous Chores

* **phpdocumentor:** bump support for reflection-docblock & type-resolver ([#2666](https://github.com/nelmio/NelmioApiDocBundle/issues/2666)) ([75a543d](https://github.com/nelmio/NelmioApiDocBundle/commit/75a543ddc4df36ba5b1bee497c75cbdb39006da8))

## [5.9.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.8.3...v5.9.0) (2026-01-02)


### Features

* Add support for static callbacks in Symfony choice constraints ([#2659](https://github.com/nelmio/NelmioApiDocBundle/issues/2659)) ([4d2f627](https://github.com/nelmio/NelmioApiDocBundle/commit/4d2f627498aa898746b21180953ab159aeb0dea7))


### Bug Fixes

* **OpenApiPhpDescriber:** Set annotation name from context, if empty ([#2658](https://github.com/nelmio/NelmioApiDocBundle/issues/2658)) ([eedb169](https://github.com/nelmio/NelmioApiDocBundle/commit/eedb1695ee8644fa0209a7b4f1566bfe4d98bcda))

## [5.8.3](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.8.2...v5.8.3) (2026-01-02)


### Miscellaneous Chores

* **deps:** bump @stoplight/elements from 9.0.12 to 9.0.13 in /utils ([#2648](https://github.com/nelmio/NelmioApiDocBundle/issues/2648)) ([57d40e3](https://github.com/nelmio/NelmioApiDocBundle/commit/57d40e30ca754e4531bcc922a984abd872baf64c))
* **deps:** bump swagger-ui-dist from 5.30.2 to 5.30.3 in /utils ([#2639](https://github.com/nelmio/NelmioApiDocBundle/issues/2639)) ([8c804b9](https://github.com/nelmio/NelmioApiDocBundle/commit/8c804b9d8b10b3717b53492b455801e04589dde3))
* **deps:** bump swagger-ui-dist from 5.30.3 to 5.31.0 in /utils ([#2655](https://github.com/nelmio/NelmioApiDocBundle/issues/2655)) ([b7fb331](https://github.com/nelmio/NelmioApiDocBundle/commit/b7fb331138df50159c9e9dda6519c8f6f1575218))
* **symfony:** support `8.0` ([#2612](https://github.com/nelmio/NelmioApiDocBundle/issues/2612)) ([51d6a51](https://github.com/nelmio/NelmioApiDocBundle/commit/51d6a5146f5e495a8bb538eac28825968b99174e))

## [5.8.2](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.8.1...v5.8.2) (2025-11-28)


### Bug Fixes

* **SplObjectStorage:** `SplObjectStorage::detach()` is deprecated since `8.5`, use method `SplObjectStorage::offsetUnset()` instead ([94f6895](https://github.com/nelmio/NelmioApiDocBundle/commit/94f6895bb4409b7404c9fe7e1b88ae426e8c310a))


### Miscellaneous Chores

* **deps:** bump @stoplight/elements from 9.0.11 to 9.0.12 in /utils ([#2625](https://github.com/nelmio/NelmioApiDocBundle/issues/2625)) ([e54c6c2](https://github.com/nelmio/NelmioApiDocBundle/commit/e54c6c2987b7349dfd7e14fc9d7b8e65afb9905d))

## [5.8.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.8.0...v5.8.1) (2025-11-14)


### Bug Fixes

* **configuration:** validate `type_info` option on Symfony 6 ([#2615](https://github.com/nelmio/NelmioApiDocBundle/issues/2615)) ([3d96b9a](https://github.com/nelmio/NelmioApiDocBundle/commit/3d96b9a9826a5dff52a6f58a88926dc5ef2d4b28))

## [5.8.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.7.1...v5.8.0) (2025-11-14)


### Features

* **#2502:** refactor `Model::$type` from property-info to type-info `Type` ([ef14213](https://github.com/nelmio/NelmioApiDocBundle/commit/ef14213ec74aa2ca3580465364a6768b21b6827c))


### Bug Fixes

* **trigger_deprecation:** incorrect & missing trigger_deprecation in `Model` class ([#2613](https://github.com/nelmio/NelmioApiDocBundle/issues/2613)) ([52858e6](https://github.com/nelmio/NelmioApiDocBundle/commit/52858e67fc702eb5eae3c0c4241d46f49534b6c9))


### Miscellaneous Chores

* **php:** bump minimum to php 8.2 ([#2611](https://github.com/nelmio/NelmioApiDocBundle/issues/2611)) ([95b2057](https://github.com/nelmio/NelmioApiDocBundle/commit/95b2057ffda1cc03b5e50788da5dae54682ac604))
* **symfony:** bumped minimum version for Symfony 7 from `^7.1` to `^7.2` ([ef14213](https://github.com/nelmio/NelmioApiDocBundle/commit/ef14213ec74aa2ca3580465364a6768b21b6827c))

## [5.7.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.7.0...v5.7.1) (2025-11-13)


### Bug Fixes

* swagger-php 5.7.0 compatatiblity ([#2598](https://github.com/nelmio/NelmioApiDocBundle/issues/2598)) ([ca4ca49](https://github.com/nelmio/NelmioApiDocBundle/commit/ca4ca49ef60de67bac03f73554b8f8fb9b9636b2))

## [5.7.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.6.5...v5.7.0) (2025-11-10)


### Features

* Implement Ulid type description in ClassDescriber ([#2556](https://github.com/nelmio/NelmioApiDocBundle/issues/2556)) ([5666ba1](https://github.com/nelmio/NelmioApiDocBundle/commit/5666ba1e5646fedc28b410cc97e0ab1a3d4ef413))


### Bug Fixes

* remove unused `TypesTrait` ([#2588](https://github.com/nelmio/NelmioApiDocBundle/issues/2588)) ([438894c](https://github.com/nelmio/NelmioApiDocBundle/commit/438894c987e2126c335d3fff86a099f097b6673f))


### Miscellaneous Chores

* **deps:** bump @stoplight/elements from 9.0.8 to 9.0.11 in /utils ([#2585](https://github.com/nelmio/NelmioApiDocBundle/issues/2585)) ([ac85a09](https://github.com/nelmio/NelmioApiDocBundle/commit/ac85a09cb8945efdc48a255fa9749fadfbcb2e05))
* **deps:** bump swagger-ui-dist from 5.29.5 to 5.30.2 in /utils ([#2586](https://github.com/nelmio/NelmioApiDocBundle/issues/2586)) ([c37c801](https://github.com/nelmio/NelmioApiDocBundle/commit/c37c8014b3ea6b4b35b053ea2d9cea0d69d29132))

## [5.6.5](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.6.4...v5.6.5) (2025-10-20)


### Bug Fixes

* version number in triggered deprecation ([#2577](https://github.com/nelmio/NelmioApiDocBundle/issues/2577)) ([b5f440c](https://github.com/nelmio/NelmioApiDocBundle/commit/b5f440c8accd069a9a279e3e5a1e1b48824637d3))


### Miscellaneous Chores

* **deps:** bump redoc from 2.5.1 to 2.5.2 in /utils ([#2574](https://github.com/nelmio/NelmioApiDocBundle/issues/2574)) ([2b49d55](https://github.com/nelmio/NelmioApiDocBundle/commit/2b49d559937be8c1590b3c927a6f6ad50c116bd1))
* **deps:** bump swagger-ui-dist from 5.29.4 to 5.29.5 in /utils ([#2575](https://github.com/nelmio/NelmioApiDocBundle/issues/2575)) ([f9fd650](https://github.com/nelmio/NelmioApiDocBundle/commit/f9fd6506fbc39d47d0262aaf2f59e5615c95e0b7))

## [5.6.4](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.6.3...v5.6.4) (2025-10-17)


### Bug Fixes

* **config:** migrate xml to php config ([#2566](https://github.com/nelmio/NelmioApiDocBundle/issues/2566)) ([2b12914](https://github.com/nelmio/NelmioApiDocBundle/commit/2b12914d369c4a6b85b30fcd0fc38ec1451ffcad))
* **swagger-php:** conflict with broken version 5.5.0 ([#2568](https://github.com/nelmio/NelmioApiDocBundle/issues/2568)) ([a9bbfa7](https://github.com/nelmio/NelmioApiDocBundle/commit/a9bbfa79c4572def8b791f936bb63e126f672ba4))


### Miscellaneous Chores

* **deps:** bump swagger-ui-dist from 5.29.3 to 5.29.4 in /utils ([#2564](https://github.com/nelmio/NelmioApiDocBundle/issues/2564)) ([254a487](https://github.com/nelmio/NelmioApiDocBundle/commit/254a487c4a8744aba8d59150de98ae18348a0e1e))
* PHPStan v2 ([#2572](https://github.com/nelmio/NelmioApiDocBundle/issues/2572)) ([3b0abc6](https://github.com/nelmio/NelmioApiDocBundle/commit/3b0abc6ca97d57922babffa8ed250a0d3d582e0e))

## [5.6.3](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.6.2...v5.6.3) (2025-10-09)


### Miscellaneous Chores

* **deps:** bump @stoplight/elements from 9.0.6 to 9.0.8 in /utils ([#2559](https://github.com/nelmio/NelmioApiDocBundle/issues/2559)) ([ab71920](https://github.com/nelmio/NelmioApiDocBundle/commit/ab7192081e4764694ae50d61246461b1d885ddcb))
* **deps:** bump redoc from 2.5.0 to 2.5.1 in /utils ([#2557](https://github.com/nelmio/NelmioApiDocBundle/issues/2557)) ([552e1df](https://github.com/nelmio/NelmioApiDocBundle/commit/552e1df377d778ba1ec9b41c44bbf4cf9f1102fc))
* **deps:** bump swagger-ui-dist from 5.29.0 to 5.29.3 in /utils ([#2560](https://github.com/nelmio/NelmioApiDocBundle/issues/2560)) ([9278d86](https://github.com/nelmio/NelmioApiDocBundle/commit/9278d869302f0a8d6acf1b45726be2a1efe17c5c))

## [5.6.2](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.6.1...v5.6.2) (2025-09-15)


### Miscellaneous Chores

* **deps:** bump swagger-ui-dist from 5.28.1 to 5.29.0 in /utils ([#2554](https://github.com/nelmio/NelmioApiDocBundle/issues/2554)) ([5ad97ac](https://github.com/nelmio/NelmioApiDocBundle/commit/5ad97ac8ee572cffb1071cedc757cf431af445c9))

## [5.6.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.6.0...v5.6.1) (2025-09-10)


### Bug Fixes

* **ModelRegistry:** ensure first registered alternative name is used ([#2553](https://github.com/nelmio/NelmioApiDocBundle/issues/2553)) ([2f3b3b7](https://github.com/nelmio/NelmioApiDocBundle/commit/2f3b3b778d132f5b33f3d09f24d44745f83606f6))


### Miscellaneous Chores

* **deps:** bump swagger-ui-dist from 5.28.0 to 5.28.1 in /utils ([#2548](https://github.com/nelmio/NelmioApiDocBundle/issues/2548)) ([dcde65f](https://github.com/nelmio/NelmioApiDocBundle/commit/dcde65f1086f87f3f7208ca1d147063a0f12ba6a))

## [5.6.0](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.5.1...v5.6.0) (2025-09-03)


### Features

* **Model:** Allow customizing the name of generated schemas. ([#2542](https://github.com/nelmio/NelmioApiDocBundle/issues/2542)) ([6a12188](https://github.com/nelmio/NelmioApiDocBundle/commit/6a121885ab53034cd86539f8ec6362a8717df218))

## [5.5.1](https://github.com/nelmio/NelmioApiDocBundle/compare/v5.5.0...v5.5.1) (2025-09-01)


### Miscellaneous Chores

* **deps:** bump swagger-ui-dist from 5.27.1 to 5.28.0 in /utils ([#2538](https://github.com/nelmio/NelmioApiDocBundle/issues/2538)) ([0f86e76](https://github.com/nelmio/NelmioApiDocBundle/commit/0f86e76f6a9c8e5a96f586857aaf205b7277fb79))

## 5.5.0
* Schemas deduplication now compare generated schemas to reduce automatically named schemas (Entity / Entity2 / Entity3 / ...).
* Added support for generic types describing

## 5.3.0
Added support for Symfony's `TranslatableInterface`

## 5.2.1
Fixed a bug where using abstract controllers would ignore various attributes like ``#[OA\Tag]`` & ``#[Security]`` on child classes

## 5.2.0
Made it possible to automatically generate security definitions based on the ``#[IsGranted]`` attribute.

```yaml
nelmio_api_doc:
    # ...

    areas:
        default:
            security:
                MyBearerScheme:
                    type: 'http'
                    scheme: 'bearer'
```

## 5.1.0
Made it possible to configure how operation ids are generated. 

```yaml
nelmio_api_doc:
    operation_id_generation: always_prepend
```

Possible values: ``always_prepend``, ``conditionally_prepend``, ``no_prepend`` or enum instance of ``Nelmio\ApiDocBundle\Describer\OperationIdGeneration``

## 4.38.2
- Support of attribute MapQueryParameter with a regexp has been improved, it now converts the regexp from PCRE to ECMA-262 for better compliance with OpenApi. 

## 4.38.0
* Added a `#[Ignore]` attribute that allows a property to be excluded from the generated schema.
```php
<?php

use Nelmio\ApiDocBundle\Attribute\Ignore;

class Foo
{
    #[Ignore]
    private string $ignoredProperty;
}
```
* Added support for the `#[MapUploadedFile]` symfony controller argument attribute

## 4.37.0
* Added Stoplight as an alternative UI option. https://stoplight.io/open-source/elements.

## 4.36.1
- Passing an array key `value` with a list of strings to the `Areas` annotation/attribute is deprecated. Pass the list of strings directly.
```diff
-#[Areas(properties: ['value' => ['foo', 'bar']])]
+#[Areas(properties: ['foo', 'bar'])]

-#[Areas(['value' => ['foo', 'bar']])]
+#[Areas(['foo', 'bar'])]
```

## 4.36.0
* Configuration option `with_annotation` has been deprecated in favor of `with_attribute`
```diff
nelmio_api_doc:
    areas:
        path_patterns:
            - ^/api/foo
-       with_annotation: true
+       with_attribute: true
```

## 4.35.0
* Added support for the symfony/type-info component
```yaml
nelmio_api_doc:
  type_info: true
```

## 4.34.0
* Changed minimum Symfony version for 7.x from 7.0 to 7.1

## 4.33.6
* Fixed Symfony 7.2 deprecation of tagged arguments

## 4.33.5
* Added new optional parameter `$context` to` PropertyDescriberInterface::supports()`

## 4.33.4
* Deprecated `null` type from `$options` in `Nelmio\ApiDocBundle\Attribute\Model::__construct()`. Pass an empty array (`[]`) instead.
* Deprecated `null` type from `$options` in `NNelmio\ApiDocBundle\Attribute\Model::__construct()`. Pass an empty array (`[]`) instead.

## 4.33.3
* Bumped swagger-ui files from `5.18.1` to `5.18.2`
* Bumped redoc files to `2.2.0`

## 4.33.2
* Fixed incorrect directory updated for swagger-ui files from version `4.33.2`

## 4.33.1
* Bumped swagger-ui files to `5.18.1`
* Fixed explicitly set default values defined in `#[OA\Property]` being overwritten

## 4.33.0
* Fixed custom JMS enum type handling
* Added support for name based serialisation of JMS enums

## 4.32.3

* Deprecated `Nelmio\ApiDocBundle\Annotation` namespace in favor of `Nelmio\ApiDocBundle\Attribute` namespace in preparation for 5.x. Consider upgrading to the new attribute syntax.
```diff 
- use Nelmio\ApiDocBundle\Annotation\Areas;
- use Nelmio\ApiDocBundle\Annotation\Model;
- use Nelmio\ApiDocBundle\Annotation\Operation;
- use Nelmio\ApiDocBundle\Annotation\Security;

+ use Nelmio\ApiDocBundle\Attribute\Areas;
+ use Nelmio\ApiDocBundle\Attribute\Model;
+ use Nelmio\ApiDocBundle\Attribute\Operation;
+ use Nelmio\ApiDocBundle\Attribute\Security;
```


## 4.32.0

* Added support to configure `options` and `serializationContext` via `nelmio_api_doc.models.names`.
* Fixed `serializationContext` not being applied to nested models.

## 4.31.0

* Added support to opt out of JMS serializer usage per endpoint by setting `useJms` in the serializationContext.
  ```php
  #[OA\Response(response: 200, content: new Model(type: UserDto::class, serializationContext: ["useJms" => false]))]
  ```

## 4.30.0
* Create top level OpenApi Tag from Tags top level annotations/attributes

## 4.25.3

* Calling `DocumentationExtension::getExtendedType()` has been deprecated in favor of `DocumentationExtension::getExtendedTypes()` to align with the deprecation introduced with `symfony/symfony` version `4.2`.


## 4.26.0

* Add ability to configure UI through configuration
```yaml
nelmio_api_doc:
  html_config:
    assets_mode: bundle
    redocly_config:
      expandResponses: '200,201'
      hideDownloadButton: true
    swagger_ui_config:
      deepLinking: true
```

## 4.25.0

* Added support for [JMS @Discriminator](https://jmsyst.com/libs/serializer/master/reference/annotations#discriminator) annotation/attribute
  ```php
  #[\JMS\Serializer\Annotation\Discriminator(field: 'type', map: ['car' => Car::class, 'plane' => Plane::class])]
  abstract class Vehicle { }
  class Car extends Vehicle { }
  class Plane extends Vehicle { }
  ```

## 4.24.0

* Added support for some integer ranges (https://phpstan.org/writing-php-code/phpdoc-types#integer-ranges).  
  Annotations attached to integer properties like:
  ```php
    /**
     * @var int<6, 11>
     * @var int<min, 11>
     * @var int<6, max>
     * @var positive-int
     * @var negative-int
     */
  ```
  will be interpreted as appropriate `minimum` and `maximum` properties in the generated OpenAPI specification.

### Minor breaking change
Dropped support for PHP 7.2 and PHP 7.3. PHP 7.4 is the minimum required version now.

## 4.23.0

* Cache configuration option `nelmio_api_doc.cache.item_id` now automatically gets the area appended.
  ```yml
  nelmio_api_doc:
      cache:
          pool: app.cache
          item_id: nelmio_api_doc.docs
      areas:
          default: 
              ...
          area1:   
              ...
  ```
  Result in cache keys: `nelmio_api_doc.docs.default` & `nelmio_api_doc.docs.area1` to be used respectively.
* Added cache configuration option per area.
  ```yml
  nelmio_api_doc:
      areas:
          default: # Manual cache configuration
              cache:
                  pool: app.cache
                  item_id: nelmio_api_doc.docs.default
              ...
          area1:   
              cache:
                  pool: app.cache
                  item_id: nelmio_api_doc.docs.area1
              ...
  ```
  Non-configured options will be inherited from `nelmio_api_doc.cache`.
* Fixed vendor extensions (`x-*`) from configuration not being outputted in the generated specification.
  ```yml
  nelmio_api_doc:
      documentation:
          info:
              title: 'My API'
              description: 'My API description'
              x-foo: 'bar'
  ```
  Now results in JSON specification:
  ```json
  {
    ...
    "info": {
      "title": "API",
      "version": "1.0",
      "x-foo": "bar"
    },
    ...
  }
  ```
* Updated nullable enum handling to align with the behaviour of other object types. It now uses wraps nullable enums with `oneOf` instead of `allOf`.

## 4.22.0

* Updated bundle directory structure to recommended file structure as described in https://symfony.com/doc/7.0/bundles/best_practices.html.

  It might be necessary to reinstall the assets:
  ```bash
    bin/console assets:install
  ```

### Breaking change
If your codebase mentions a file or directory by path then an update to this path is necessary. For example to following configuration:
```yaml
doc-api:
    resource: "@NelmioApiDocBundle/Resources/config/routing/swaggerui.xml"
    prefix: /api/doc
```
Becomes:
```yaml
doc-api:
    resource: "@NelmioApiDocBundle/config/routing/swaggerui.xml"
    prefix: /api/doc
```

## 4.21.0

* Added bundle configuration options `nelmio_api_doc.cache.pool` and `nelmio_api_doc.cache.item_id`.
  ```yml
  nelmio_api_doc:
      cache:
          pool: app.cache
          item_id: nelmio_api_doc.docs
  ```
  
## 4.20.0

* Added Redocly as an alternative to Swagger UI. https://github.com/Redocly/redoc.
* Added support for describing dictionary types in OpenAPI 3.0.

## 4.17.0

* Passing groups to `PropertyDescriberInterface::describe()` via the `$groups` parameter is deprecated, the parameter will get removed in a future version. Pass groups via `$context['groups']` instead.


## 4.0.0

* Added support of OpenAPI 3.0. The internals were completely reworked and this version introduces BC breaks.

## 3.7.0


* Added `@SerializedName` annotation support and name converters when using Symfony >= 4.2.
* Removed pattern added from the Expression Violation message.
* Added FOSRestBundle 3.x support
* Added `@SWG` annotations support at methods level in models

## 3.3.0


* Usage of Google Fonts was removed. System fonts `serif` / `sans` will be used instead.
  This can lead to a different look on different operating systems.
  You can [re-add Google Fonts again manually by overriding the template](https://symfony.com/doc/current/bundles/NelmioApiDocBundle/faq.html#re-add-google-fonts).

* The Twig template for the Swagger UI now contains blocks to make it easier to overwrite certain parts.
  See the [official documentation](https://symfony.com/doc/current/bundles/NelmioApiDocBundle/customization.html) how to do this.

## 3.2.0 (2018-03-24)

* Add a documentation form extension. Use the ``documentation`` option to define how a form field is documented.
* Allow references to config definitions in controllers.
* Using `@Model` implicitly in `@SWG\Schema`, `@SWG\Items` and `@SWG\Property` is deprecated. Use `ref=@Model()` instead.

  Before:
  ```php
  /**
   * This was considered as an array of models.
   *
   * @SWG\Property(@Model(type=FooClass::class))
   */
  ```

  After:
  ```php
  /**
   * For an individual object:
   * @SWG\Property(ref=@Model(type=FooClass::class))
   *
   * For an array:
   * @SWG\Property(type="array", @SWG\Items(ref=@Model(type=FooClass::class)))
   */
  ```

Config
* `nelmio_api_doc.areas` added support to filter by host patterns.

  ```yml
  nelmio_api_doc:
      areas: [ host_patterns: [ ^api\. ] ]
  ```

* Added dependency for "symfony/options-resolver:^3.4.4|^4.0"

## 3.1.0 (2018-01-28)

* Added Symfony Validator constraints support

Symfony Forms
* Support for boolean checkbox
* Support for integer

JMS Serializer
* Support JMS `int` (alias for `integer`)
* Also process phpdoc annotations

SwaggerPHP
* Handle `enum` and `default` properties from SwaggerPHP annotation
* Support `@Security` annotations

Config
* `nelmio_api_doc.routes` has been replaced by `nelmio_api_doc.areas`. Please update your config accordingly.

  Before:
  ```yml
  nelmio_api_doc:
      routes: [ path_patterns: [ /api ] ]
  ```

  After:
  ```yml
  nelmio_api_doc:
      areas: [ path_patterns: [ /api ] ]
  ```

## 3.0.0 (2017-12-10)

Large refactoring introducing `zircote/swagger-php` for swagger annotations.

See UPGRADE-3.0.md for upgrading instructions.
