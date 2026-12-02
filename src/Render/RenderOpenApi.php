<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Render;

use Nelmio\ApiDocBundle\Exception\RenderInvalidArgumentException;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

class RenderOpenApi
{
    public const HTML = 'html';
    public const JSON = 'json';
    public const YAML = 'yaml';

    private ContainerInterface $generatorLocator;

    /** @var array<string, OpenApiRenderer|null> */
    private array $openApiRenderers = [];

    public function __construct(ContainerInterface $generatorLocator, ?OpenApiRenderer ...$openApiRenderers)
    {
        $this->generatorLocator = $generatorLocator;
        foreach ($openApiRenderers as $openApiRenderer) {
            if (null === $openApiRenderer) {
                continue;
            }

            $this->openApiRenderers[$openApiRenderer->getFormat()] = $openApiRenderer;
        }
    }

    /**
     * @return string[]
     */
    public function getAvailableFormats(): array
    {
        return array_keys($this->openApiRenderers);
    }

    /**
     * @param array<string, mixed> $extraOptions
     *
     * @return string
     */
    public function renderFromRequest(Request $request, string $format, string $area, array $extraOptions = [])
    {
        $options = [];
        if ('' !== $request->getBaseUrl()) {
            $options += [
                'fallback_url' => $request->getSchemeAndHttpHost().$request->getBaseUrl(),
            ];
        }
        $options += $extraOptions;

        return $this->render($format, $area, $options);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws \InvalidArgumentException If the area to dump is not valid
     */
    public function render(string $format, string $area, array $options = []): string
    {
        if (!$this->generatorLocator->has($area)) {
            throw new RenderInvalidArgumentException(\sprintf('Area "%s" is not supported.', $area));
        } elseif (!\array_key_exists($format, $this->openApiRenderers)) {
            throw new RenderInvalidArgumentException(\sprintf('Format "%s" is not supported.', $format));
        }

        $spec = $this->generatorLocator->get($area)->generate();

        $servers = $this->getServersFromOptions($spec, $options);
        if (null !== $servers) {
            $spec = $this->withServers($spec, $servers);
        }

        return $this->openApiRenderers[$format]->render($spec, $options);
    }

    /**
     * @param array<string, mixed> $spec
     * @param array<string, mixed> $options
     *
     * @return list<array<string, mixed>>|null
     */
    private function getServersFromOptions(array $spec, array $options): ?array
    {
        if (\array_key_exists('server_url', $options)) {
            return [['url' => $options['server_url']]];
        }

        if (isset($spec['servers'])) {
            return null;
        }

        if (\array_key_exists('fallback_url', $options)) {
            return [['url' => $options['fallback_url']]];
        }

        return null;
    }

    /**
     * Puts the servers right after the "info" (where the compiler puts them).
     *
     * @param array<string, mixed>       $spec
     * @param list<array<string, mixed>> $servers
     *
     * @return array<string, mixed>
     */
    private function withServers(array $spec, array $servers): array
    {
        unset($spec['servers']);

        $result = [];
        foreach ($spec as $key => $value) {
            $result[$key] = $value;
            if ('info' === $key) {
                $result['servers'] = $servers;
            }
        }
        $result['servers'] ??= $servers;

        return $result;
    }
}
