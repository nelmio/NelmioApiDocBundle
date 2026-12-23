<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PriorityTaggedServiceTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Compiler Pass to identify and register custom augmenters.
 *
 * @internal
 */
final class CustomAugmenterPass implements CompilerPassInterface
{
    use PriorityTaggedServiceTrait;

    public const TAG = 'nelmio_api_doc.augmenter';

    /**
     * The tag of the swagger-php classic processors, not supported anymore.
     */
    private const LEGACY_TAG = 'nelmio_api_doc.swagger.processor';

    /**
     * Process services tagged as 'nelmio_api_doc.augmenter'.
     *
     * @param ContainerBuilder $container The container builder
     */
    public function process(ContainerBuilder $container): void
    {
        $legacy = array_keys($container->findTaggedServiceIds(self::LEGACY_TAG));
        if ([] !== $legacy) {
            throw new \LogicException(\sprintf('The "%s" tag is not supported anymore, swagger-php processors are replaced by augmenters of the spec pipeline: tag "%s" with "%s" instead (an "OpenApi\Utils\PipeInterface" or a "callable(OpenApi\Specification)").', self::LEGACY_TAG, implode('", "', $legacy), self::TAG));
        }

        // Find the OpenAPI builder service.
        $definition = $container->findDefinition('nelmio_api_doc.open_api.builder');

        foreach ($this->findAndSortTaggedServices(self::TAG, $container) as $reference) {
            $tags = $container->findDefinition((string) $reference)->getTag(self::TAG);

            // See if the augmenter has a 'before' attribute.
            $before = null;
            foreach ($tags as $tag) {
                if (isset($tag['before'])) {
                    $before = $tag['before'];
                }
            }

            $definition->addMethodCall('addAugmenter', [$reference, $before]);
        }
    }
}
