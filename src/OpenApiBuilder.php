<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Nelmio\ApiDocBundle\Attribute;
namespace Nelmio\ApiDocBundle;

use OpenApi\Builder;
use OpenApi\Builder\Result;
use OpenApi\Specification;
use OpenApi\Utils\Pipeline;
use Psr\Log\LoggerInterface;

/**
 * Compiles the specification the describers built into an OpenAPI document, with the swagger-php
 * spec pipeline (augmenters + compiler).
 *
 * It holds the augmenters added with dependency injection; each build runs on a fresh swagger-php
 * `Builder`, so no state is shared between two builds.
 *
 * @internal
 */
final class OpenApiBuilder
{
    public const DEFAULT_VERSION = '3.0.0';

    /**
     * @var list<array{callable, string|null}>
     */
    private array $augmenters = [];

    /**
     * @var list<string>
     */
    private array $removedAugmenters = [];

    public function __construct(
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Adds an augmenter to the pipeline, at the end or before the augmenter of the given class.
     *
     * An augmenter is a `callable(Specification): void`, usually an `OpenApi\Utils\PipeInterface`.
     */
    public function addAugmenter(callable $augmenter, ?string $before = null): void
    {
        $this->augmenters[] = [$augmenter, $before];
    }

    /**
     * Removes the augmenter of the given class from the pipeline.
     *
     * @param class-string $class
     */
    public function removeAugmenter(string $class): void
    {
        $this->removedAugmenters[] = $class;
    }

    /**
     * @return array<string, mixed> the OpenAPI document
     */
    public function build(Specification $specification, ?string $version = null): array
    {
        return $this->createBuilder($specification)
            ->setVersion($version ?? $specification->openapi->version ?? self::DEFAULT_VERSION)
            ->withAugmenters($this->configureAugmenters(...))
            ->build()
            ->toArray();
    }

    private function createBuilder(Specification $specification): Builder
    {
        return new class($specification, $this->logger) extends Builder {
            public function __construct(
                private readonly Specification $specification,
                ?LoggerInterface $logger,
            ) {
                parent::__construct($logger);
            }

            public function build(): Result
            {
                // the spec pipeline, whatever the default mode of the installed swagger-php version
                return $this->doBuildSpec();
            }

            protected function createSpecification(): Specification
            {
                return $this->specification;
            }
        };
    }

    /**
     * @param Pipeline<Specification> $pipeline
     */
    private function configureAugmenters(Pipeline $pipeline): void
    {
        foreach ($this->removedAugmenters as $class) {
            $pipeline->remove($class);
        }

        foreach ($this->augmenters as [$augmenter, $before]) {
            if (null === $before) {
                $pipeline->add($augmenter);
            } else {
                $pipeline->insert($augmenter, $before);
            }
        }
    }
}
