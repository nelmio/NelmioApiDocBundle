Augmenters
==========

Once every describer ran and the models are registered, the document is compiled with the
`swagger-php`_ spec pipeline: a list of *augmenters*, each one receiving the ``OpenApi\Specification``
under construction, followed by a compiler that writes the OpenAPI document.

You can add your own augmenter to post-process the whole document, for instance to add a vendor
extension to every operation.

.. note::

    Augmenters replace the swagger-php *processors* of NelmioApiDocBundle 5.x (tag
    ``nelmio_api_doc.swagger.processor``). See `UPGRADE-6.0.md`_.

Creating an augmenter
---------------------

An augmenter is a ``callable`` receiving the ``OpenApi\Specification``, usually a class implementing
``OpenApi\Utils\PipeInterface``. The ``group()`` it returns (``resolve``, ``reduce`` or ``augment``,
see ``OpenApi\Augmenter\Group``) says in which phase of the pipeline it runs; a plain callable runs
in the ``augment`` phase.

.. code-block:: php

    namespace App\OpenApi;

    use OpenApi\Augmenter\Group;
    use OpenApi\Specification;
    use OpenApi\Utils\PipeInterface;

    /**
     * @implements PipeInterface<Specification>
     */
    class InternalOperationsAugmenter implements PipeInterface
    {
        public function __invoke(mixed $payload): mixed
        {
            \assert($payload instanceof Specification);

            foreach ($payload->operations as $operation) {
                if (str_starts_with((string) $operation->path, '/internal')) {
                    $operation->x = ['internal' => true] + ($operation->x ?? []);
                }
            }

            return null;
        }

        public function group(): Group
        {
            return Group::Augment;
        }
    }

Registering the augmenter
-------------------------

Tag the service with ``nelmio_api_doc.augmenter``. The optional ``priority`` attribute orders the
augmenters of the bundle and yours, and ``before`` inserts the augmenter before the first augmenter
of the given class:

.. code-block:: yaml

    services:
        App\OpenApi\InternalOperationsAugmenter:
            tags:
                - { name: 'nelmio_api_doc.augmenter', priority: -100 }

To remove the components that no operation references (what the swagger-php
``CleanUnusedComponents`` processor did), register swagger-php's ``Cleanup`` augmenter, which the bundle
disables by default:

.. code-block:: yaml

    services:
        OpenApi\Augmenter\Cleanup:
            tags:
                - { name: 'nelmio_api_doc.augmenter', priority: -100 }

.. _`swagger-php`: https://github.com/zircote/swagger-php
.. _`UPGRADE-6.0.md`: https://github.com/nelmio/NelmioApiDocBundle/blob/6.x/UPGRADE-6.0.md
