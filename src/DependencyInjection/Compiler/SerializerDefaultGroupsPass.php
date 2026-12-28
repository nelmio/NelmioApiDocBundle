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
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Applies the "enable_default_groups" option of the serializer's default context to the described models.
 *
 * @internal
 */
final class SerializerDefaultGroupsPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter('serializer.default_context') || !$container->hasDefinition('nelmio_api_doc.model_describers.object')) {
            return;
        }

        $defaultContext = $container->getParameterBag()->resolveValue($container->getParameter('serializer.default_context'));

        $container->getDefinition('nelmio_api_doc.model_describers.object')
            ->setArgument('$enableDefaultGroups', (bool) ($defaultContext['enable_default_groups'] ?? false));
    }
}
