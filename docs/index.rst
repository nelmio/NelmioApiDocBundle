NelmioApiDocBundle
==================

The **NelmioApiDocBundle** bundle allows you to generate documentation in the
OpenAPI (Swagger) format and provides a sandbox to interactively experiment with the API.

What's supported?
-----------------

This bundle supports *Symfony* route requirements, *Symfony* request mapping (:doc:`symfony_attributes`), PHP attributes, `Swagger-Php`_ spec attributes (``OpenApi\Spec``, swagger-php 7),
`FOSRestBundle`_ attributes and applications using `Api-Platform`_.

.. _`Swagger-Php`: https://github.com/zircote/swagger-php
.. _`FOSRestBundle`: https://github.com/FriendsOfSymfony/FOSRestBundle
.. _`Api-Platform`: https://github.com/api-platform/api-platform

For models, it supports the `Symfony serializer`_ , the `JMS serializer`_ and the `willdurand/Hateoas`_ library.
It does also support `Symfony form`_ types.

Attributes are supported from version 4.7 and PHP 8.1 onward.

Migrate from 5.x to 6.0
-----------------------

6.0 requires swagger-php 7 and reads its spec attributes (``OpenApi\Spec``) instead of the classic ones
(``OpenApi\Attributes``), deprecated by swagger-php 7. `To migrate from 5.x to 6.0, follow our guide.`__

__ https://github.com/nelmio/NelmioApiDocBundle/blob/6.x/UPGRADE-6.0.md

Migrate from 4.x to 5.0
-----------------------

`To migrate from 4.x to 5.0, follow our guide.`__

__ https://github.com/nelmio/NelmioApiDocBundle/blob/5.x/UPGRADE-5.0.md

Installation
------------

Open a command console, enter your project directory and execute the following command to download the latest version of this bundle:

.. code-block:: bash

    $ composer require nelmio/api-doc-bundle

By default, only routes under ``/api`` are documented. Update the regexp at ``nelmio_api_doc.areas.path_patterns`` in ``config/packages/nelmio_api_doc.yaml`` to change this policy.

To browse your documentation with a UI, you need to enable a UI route. If you're using **Flex**, the installer should have created a ``config/routes/nelmio_api_doc.yaml`` file with a JSON route enabled and the UI route commented out. Uncomment the UI of your choice (all UIs require the ``twig`` and ``asset`` packages):

.. configuration-block::

    .. code-block:: yaml

        # config/routes/nelmio_api_doc.yaml
        app.swagger:
            path: /api/doc.json
            methods: GET
            defaults: { _controller: nelmio_api_doc.controller.swagger }

        # YAML formatted
        app.swagger_yaml:
            path: /api/doc.yaml
            methods: GET
            defaults: { _controller: nelmio_api_doc.controller.swagger_yaml }

        # Uncomment one of the following to enable a documentation UI:
        app.swagger_ui:
            path: /api/doc
            methods: GET
            defaults: { _controller: nelmio_api_doc.controller.swagger_ui }

        # app.redocly:
        #     path: /api/doc
        #     methods: GET
        #     defaults: { _controller: nelmio_api_doc.controller.redocly }

        # app.stoplight:
        #     path: /api/doc
        #     methods: GET
        #     defaults: { _controller: nelmio_api_doc.controller.stoplight }

        # app.scalar:
        #     path: /api/doc
        #     methods: GET
        #     defaults: { _controller: nelmio_api_doc.controller.scalar }

    .. code-block:: php

        // config/routes/nelmio_api_doc.php
        use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

        return static function (RoutingConfigurator $routes): void {
            $routes->add('app.swagger', '/api/doc.json')
                ->controller('nelmio_api_doc.controller.swagger')
                ->methods(['GET']);

            // # YAML formatted
            $routes->add('app.swagger_yaml', '/api/doc.yaml')
                ->controller('nelmio_api_doc.controller.swagger_yaml')
                ->methods(['GET']);

            // Uncomment one of the following to enable a documentation UI:
            $routes->add('app.swagger_ui', '/api/doc')
                ->controller('nelmio_api_doc.controller.swagger_ui')
                ->methods(['GET']);

            // $routes->add('app.redocly', '/api/doc')
            //     ->controller('nelmio_api_doc.controller.redocly')
            //     ->methods(['GET']);

            // $routes->add('app.stoplight', '/api/doc')
            //     ->controller('nelmio_api_doc.controller.stoplight')
            //     ->methods(['GET']);

            // $routes->add('app.scalar', '/api/doc')
            //     ->controller('nelmio_api_doc.controller.scalar')
            //     ->methods(['GET']);
        };

.. note::

    If you're not using Flex, then add the bundle to your kernel::

        class AppKernel extends Kernel
        {
            public function registerBundles(): iterable
            {
                $bundles = [
                    // ...

                    new Nelmio\ApiDocBundle\NelmioApiDocBundle(),
                ];

                // ...
            }
        }

    Then register the routes manually in ``config/routes.yaml`` (same format as shown above).

As you just installed the bundle, you'll likely see routes you don't want in
your documentation such as ``/_profiler/``. To fix this, you can filter the
routes that are documented by configuring the bundle:

.. code-block:: yaml

    # config/packages/nelmio_api_doc.yaml
    nelmio_api_doc:
        areas:
            path_patterns: # an array of regexps (document only routes under /api, except /api/doc)
                - ^/api(?!/doc$)
            host_patterns: # document only routes with a host of the form api.*
                - ^api\.

.. tip::

     `Twig <https://symfony.com/components/Twig%20Bundle>`_ and `Assets <https://symfony.com/components/asset>`_ packages are needed to use any of the documentation UIs (Swagger UI, Redocly, Stoplight, Scalar).

How does this bundle work?
--------------------------

It generates an OpenAPI documentation from your Symfony app thanks to
**Describers**. One extracts data from SwaggerPHP attributes, one from your
routes, etc.

If you configured one of the UI routes above (e.g. ``app.swagger_ui``), you can browse your
documentation at ``http://example.org/api/doc``.

Using the bundle
----------------

You can configure global information in the bundle configuration ``documentation.info`` section (take a look at
`the OpenAPI 3.0 specification (formerly Swagger)`_ to know the available fields).

.. code-block:: yaml

    nelmio_api_doc:
        documentation:
            servers:
              - url: http://api.example.com/unsafe
                description: API over HTTP
              - url: https://api.example.com/secured
                description: API over HTTPS
            info:
                title: My App
                description: This is an awesome app!
                version: 1.0.0
                x-build: #CommitHash
            components:
                securitySchemes:
                    Bearer:
                        type: http
                        scheme: bearer
                        bearerFormat: JWT
            security:
                - Bearer: []

.. _`the OpenAPI 3.0 specification (formerly Swagger)`: https://swagger.io/docs/specification

.. note::

    If you're using Flex, this config is there by default under ``config/packages/nelmio_api_doc.yaml``. Don't forget to adapt it to your app!

.. tip::

    This configuration field can more generally be used to store your documentation as yaml.
    You may find in the ``.yaml`` files from `SwaggerPHP examples`_.

To document your routes, you can use the SwaggerPHP attributes and the
``#[Model]`` attribute in your controllers::

.. configuration-block::

    .. code-block:: php-attributes

        namespace AppBundle\Controller;

        use AppBundle\Entity\Reward;
        use AppBundle\Entity\User;
        use Nelmio\ApiDocBundle\Attribute\Model;
        use Nelmio\ApiDocBundle\Attribute\Security;
        use OpenApi\Spec as OA;
        use Symfony\Component\Routing\Attribute\Route;

        class UserController
        {
            /**
             * List the rewards of the specified user.
             *
             * This call takes into account all confirmed awards, but not pending or refused awards.
             */
            #[Route('/api/{user}/rewards', methods: ['GET'])]
            #[OA\Response(
                response: 200,
                description: 'Returns the rewards of a user',
                content: new OA\MediaType\Json(
                    type: 'array',
                    items: new Model(type: AlbumDto::class, groups: ['full'])
                )
            )]
            #[OA\Parameter(
                name: 'order',
                in: 'query',
                description: 'The field used to order rewards',
                schema: new OA\Schema(type: 'string')
            )]
            #[OA\Tag(name: 'rewards')]
            #[Security(name: 'Bearer')]
            public function fetchUserRewardsAction(User $user)
            {
                // ...
            }
        }


The normal PHPDoc block on the controller method is used for the summary and description.

.. tip::

    Examples of using the attributes/annotations can be found in `SwaggerPHP examples`_.
    However, unlike in those examples, when using this bundle you don't need to specify paths and you can easily document models as well as some
    other properties described below as they can be automatically be documented using the Symfony integration.

.. tip::

    **NelmioApiDocBundle** understands **symfony's** controller attributes.
    Using these attributes inside your controller allows this bundle to automatically create the necessary documentation.
    More information can be found here: :doc:`symfony_attributes`.

Use Models
----------

As shown in the example above, the bundle provides the ``#[Model]`` attribute.
Use it instead of a definition reference and the bundle will deduce your model properties.

.. note::

    A model can be a Symfony form type, a Doctrine ORM entity or a general PHP object.

This attribute has two options:

* ``type`` to specify your model's type::

.. configuration-block::

    .. code-block:: php-attributes

        #[OA\Response(
            response: 200,
            description: 'Successful response',
            content: new Model(type: User::class)
        )]

* ``groups`` to specify the serialization groups used to (de)serialize your model::


.. configuration-block::

    .. code-block:: php-attributes

        #[OA\Response(
            response: 200,
            description: 'Successful response',
            content: new Model(type: User::class, groups: ['non_sensitive_data'])
        )]

* ``groups`` may also be used to specify the constraint validation groups used
  to (de)serialize your model, but this must be enabled in configuration::

.. code-block:: yaml

    nelmio_api_doc:
        use_validation_groups: true
        # ...

With this enabled, groups set in the model will apply to both serializer
properties and validator constraints. Take the model class below:

.. configuration-block::

    .. code-block:: php-attributes

        use Symfony\Component\Serializer\Attribute\Groups;
        use Symfony\Component\Validator\Constraints as Assert;

        class UserDto
        {
            #[Groups(['default', 'create', 'update'])]
            #[Assert\NotBlank(groups: ['default', 'create'])]
            public string $username;
        }

The ``NotBlank`` constraint will apply only to the ``default`` and ``create``
group, but not ``update``. In more practical terms: the ``username`` property
would show as ``required`` for both model create and default, but not update.
When using code generators to build API clients, this often translates into
client side validation and types. ``NotBlank`` adding ``required`` will cause
that property type to not be nullable, for example.

.. configuration-block::

    .. code-block:: php-attributes

        use OpenApi\Spec as OA;

        // shows `username` as `required` in the OpenAPI schema (not nullable)
        #[OA\Response(response: 200, content: new Model(type: UserDto::class, groups: ['default']))]

        // Similarly, this will make the username `required` in the create  schema
        #[OA\RequestBody(content: new Model(type: UserDto::class, groups: ['create']))]

        // But for updates, the `username` property will not be required
        #[OA\RequestBody(content: new Model(type: UserDto::class, groups: ['update']))]


.. tip::

     ``#[Model]`` is a schema reference (an ``OpenApi\Spec\Schema\Ref``): it goes wherever a schema goes.
     Used as the ``content`` of ``#[OA\Response]`` or ``#[OA\RequestBody]``, it is expanded into one media type
     per configured media type (``nelmio_api_doc.media_types``, ``application/json`` by default).

     To use ``#[Model]`` within a ``#[OA\Schema]`` or a ``#[OA\Property]``, use it as the schema (or as its ``ref``)::

.. configuration-block::

    .. code-block:: php-attributes

        #[OA\Response(
            content: new OA\MediaType\Json(schema: new Model(type: User::class))
        )]
         /**
          * or
          */
        #[OA\Response(
            content: new OA\MediaType\Xml(schema: new OA\Schema(
                type: 'object',
                properties: [
                    new OA\Property(property: 'foo', schema: new Model(type: FooClass::class))
                ]
            ))
        )]

Serializer context
~~~~~~~~~~~~~~~~~~

When using the Symfony serializer, the ``#[Context]`` attribute is taken into account
when describing a model. It can be placed on a property, on a getter, or on the class
itself, and the context it declares is merged into the context used to describe that
property:

.. configuration-block::

    .. code-block:: php-attributes

        use Nelmio\ApiDocBundle\ModelDescriber\EnumModelDescriber;
        use Symfony\Component\Serializer\Attribute\Context;

        enum ArticleType: string
        {
            case DRAFT = 'draft';
            case FINAL = 'final';
        }

        class Article
        {
            // documented with the enum values ("draft", "final")
            public ArticleType $type;

            // documented with the enum names ("DRAFT", "FINAL"), requires a backed enum
            #[Context([EnumModelDescriber::FORCE_NAMES => true])]
            public ArticleType $typeByName;

            // documented using the `preview` serialization group
            #[Context(['groups' => ['preview']])]
            public Author $author;
        }

The context declared by the ``#[Context]`` attribute wins over the context declared by
the ``#[Model]`` that references the class, but only for the keys it declares. A
``#[Context]`` restricted to serialization groups is applied only when the model is
documented with one of those groups:

.. configuration-block::

    .. code-block:: php-attributes

        #[Context(context: [EnumModelDescriber::FORCE_NAMES => true], groups: ['preview'])]

Only the top-level groups of the ``#[Model]`` are taken into account here. A per-property
override such as ``groups: ['author' => ['preview']]`` does not activate it.

The resulting context is also inherited by every model nested below the property, so a
``#[Context]`` on an object property applies to that object and to everything it
contains.

Symfony Form types
~~~~~~~~~~~~~~~~~~

You can customize the documentation of a form field using the ``documentation`` option::

    $builder->add('username', TextType::class, [
        'documentation' => [
            'type' => 'string', // would have been automatically detected in this case
            'description' => 'Your username.',
        ],
    ]);

See the `OpenAPI 3.0 specification`__ to see all the available fields of the ``documentation`` option (it accepts the same fields as an OpenAPI ``Schema`` object).

__ https://swagger.io/specification/


General PHP objects
~~~~~~~~~~~~~~~~~~~

.. tip::

    **If you're not using the JMS Serializer**, the `Symfony PropertyInfo component`_ is used to describe your models.
    It supports doctrine attributes, type hints, and even PHP doc blocks.
    It does also support serialization groups when using the Symfony serializer.

    **If you're using the JMS Serializer**, the metadata of the JMS serializer are used by default to describe your
    models. Additional information is extracted from the PHP doc block comment,
    but the property types must be specified in the JMS attributes.

    NOTE: If you are using serialization contexts (e.g. Groups) each permutation will be treated as a separate Path. For example if you have the following two variations defined in different places in your code:

    .. code-block:: php

        /**
         * A nested serializer property with no context group
         *
         * @JMS\VirtualProperty
         * @JMS\Type('ArrayCollection<App\Response\ItemResponse>')
         * @JMS\Since('1.0')
         *
         * @return Collection|ItemResponse[]
         */
        public function getItems(): Collection|array
        {
            return $this->items;
        }


    .. configuration-block::

        .. code-block:: php-attributes

            #[OA\Property(schema: new Model(type: App\Response\ItemResponse::class, groups: ['Default']))]

    It will generate two different component schemas (ItemResponse, ItemResponse2), even though Default and blank are the same. This is by design.

    In case you prefer using the `Symfony PropertyInfo component`_ (you
    won't be able to use JMS serialization groups), you can disable JMS serializer
    support in your config:

    .. code-block:: yaml

        nelmio_api_doc:
            models: { use_jms: false }

    Alternatively, it is also possible to opt out of JMS serializer usage per endpoint by setting ``useJms`` in the serializationContext:

    .. configuration-block::

        .. code-block:: php-attributes

            #[OA\Response(response: 200, content: new Model(type: UserDto::class, serializationContext: ['useJms' => false]))]

    When using the JMS serializer combined with `willdurand/Hateoas`_ (and the `BazingaHateoasBundle`_),
    HATEOAS metadata are automatically extracted

.. tip::

    Enable the `TypeInfo component`_ in your configuration to improve automatic type guessing:

    .. code-block:: yaml

        nelmio_api_doc:
            type_info: true
            # ...

If you want to customize the documentation of an object's property, you can use ``#[OA\Property]``::


.. configuration-block::

    .. code-block:: php-attributes

        use Nelmio\ApiDocBundle\Attribute\Model;
        use OpenApi\Spec as OA;

        class User
        {
            /**
             * @var int
             */
            #[OA\Property(schema: new OA\Schema(description: 'The unique identifier of the user.'))]
            public $id;

            #[OA\Property(schema: new OA\Schema(type: 'string', maxLength: 255))]
            public $username;

            #[OA\Property(schema: new Model(type: User::class))]
            public $friend;

            #[OA\Property(schema: new OA\Schema(description: 'This is my coworker!'))]
            public setCoworker(User $coworker) {
                // ...
            }
        }

The schema keywords (``type``, ``description``, ``maxLength``, ...) go into the ``schema`` of the
``#[OA\Property]`` (or into a ``#[OA\Schema]`` placed on the property itself). See the `OpenAPI 3.0 specification`__ to
see all the available fields of a schema.

__ https://swagger.io/specification/

Learn more
----------

If you need more complex features, take a look at:

.. toctree::
    :maxdepth: 1

    areas
    alternative_names
    customization/index
    commands
    security
    symfony_attributes
    configuration_reference
    frankenphp
    faq
    community

.. _`SwaggerPHP examples`: https://github.com/zircote/swagger-php/tree/master/docs/examples
.. _`Symfony PropertyInfo component`: https://symfony.com/doc/current/components/property_info.html
.. _`TypeInfo component`: https://symfony.com/doc/current/components/type_info.html
.. _`willdurand/Hateoas`: https://github.com/willdurand/Hateoas
.. _`BazingaHateoasBundle`: https://github.com/willdurand/BazingaHateoasBundle
.. _`JMS serializer`: https://jmsyst.com/libs/serializer
.. _`Symfony form`: https://symfony.com/doc/current/forms.html
.. _`Symfony serializer`: https://symfony.com/doc/current/components/serializer.html
