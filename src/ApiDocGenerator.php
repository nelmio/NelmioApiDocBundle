<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle;

use Nelmio\ApiDocBundle\Describer\DescriberInterface;
use Nelmio\ApiDocBundle\Describer\ModelRegistryAwareInterface;
use Nelmio\ApiDocBundle\Model\ModelRegistry;
use Nelmio\ApiDocBundle\ModelDescriber\ModelDescriberInterface;
use Nelmio\ApiDocBundle\OpenApiPhp\ModelRegister;
use OpenApi\Specification;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerAwareTrait;
use Symfony\Contracts\Service\ResetInterface;

final class ApiDocGenerator implements ResetInterface
{
    use LoggerAwareTrait;

    /** @var array<string, mixed>|null */
    private ?array $openApi = null;

    /** @var iterable|DescriberInterface[] */
    private $describers;

    /** @var iterable|ModelDescriberInterface[] */
    private $modelDescribers;

    private ?CacheItemPoolInterface $cacheItemPool;

    private string $cacheItemId;

    /** @var string[] */
    private $alternativeNames = [];

    /** @var string[] */
    private $mediaTypes = ['json'];
    /**
     * @var ?string
     */
    private $openApiVersion;

    private ?OpenApiBuilder $builder;

    /**
     * @param DescriberInterface[]|iterable      $describers
     * @param ModelDescriberInterface[]|iterable $modelDescribers
     */
    public function __construct($describers, $modelDescribers, ?CacheItemPoolInterface $cacheItemPool = null, ?string $cacheItemId = null, ?OpenApiBuilder $builder = null)
    {
        $this->describers = $describers;
        $this->modelDescribers = $modelDescribers;
        $this->cacheItemPool = $cacheItemPool;
        $this->cacheItemId = $cacheItemId ?? 'openapi_doc';
        $this->builder = $builder;
    }

    /**
     * @param string[] $alternativeNames
     */
    public function setAlternativeNames(array $alternativeNames): void
    {
        $this->alternativeNames = $alternativeNames;
    }

    /**
     * @param string[] $mediaTypes
     */
    public function setMediaTypes(array $mediaTypes): void
    {
        $this->mediaTypes = $mediaTypes;
    }

    public function setOpenApiVersion(?string $openApiVersion): void
    {
        $this->openApiVersion = $openApiVersion;
    }

    /**
     * Generates the OpenAPI document.
     *
     * @return array<string, mixed>
     */
    public function generate(): array
    {
        if (null !== $this->openApi) {
            return $this->openApi;
        }

        if (null !== $this->cacheItemPool) {
            $item = $this->cacheItemPool->getItem($this->cacheItemId);
            if ($item->isHit()) {
                return $this->openApi = $item->get();
            }
        }

        // Keep the document in a local variable until generation succeeds so a failed
        // generation cannot poison subsequent requests (FrankenPHP / long-lived workers).
        $builder = $this->builder ?? new OpenApiBuilder($this->logger);
        $openApi = $builder->build($this->describe(...), $this->openApiVersion);

        if (isset($item)) {
            $this->cacheItemPool->save($item->set($openApi));
        }

        return $this->openApi = $openApi;
    }

    /**
     * Describes the API into the specification swagger-php assembles for one build.
     */
    private function describe(Specification $specification): void
    {
        $modelRegistry = new ModelRegistry($this->modelDescribers, $specification, $this->alternativeNames);
        if (null !== $this->logger) {
            $modelRegistry->setLogger($this->logger);
        }
        foreach ($this->describers as $describer) {
            if ($describer instanceof ModelRegistryAwareInterface) {
                $describer->setModelRegistry($modelRegistry);
            }

            $describer->describe($specification);
        }

        // Register model attributes
        $modelRegister = new ModelRegister($modelRegistry, $this->mediaTypes);
        $modelRegister($specification);

        // Calculate the associated schemas
        $modelRegistry->registerSchemas();
    }

    public function reset(): void
    {
        $this->openApi = null;
    }
}
