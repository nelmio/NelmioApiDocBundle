<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase as BaseWebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The helpers work on the generated document decoded from JSON: objects are \stdClass, fields that
 * are not set do not exist.
 */
class WebTestCase extends BaseWebTestCase
{
    /**
     * @param array<mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOpenApiDefinition(string $area = 'default'): array
    {
        return static::$kernel->getContainer()->get(\sprintf('nelmio_api_doc.generator.%s', $area))->generate();
    }

    /**
     * The generated document, decoded from its JSON representation.
     */
    protected function getOpenApiObject(string $area = 'default'): \stdClass
    {
        return self::toObject($this->getOpenApiDefinition($area));
    }

    /**
     * @param array<mixed> $data
     */
    protected static function toObject(array $data): \stdClass
    {
        return json_decode(json_encode($data, \JSON_THROW_ON_ERROR), false, 512, \JSON_THROW_ON_ERROR);
    }

    public function hasModel(string $name, string $area = 'default'): bool
    {
        $api = $this->getOpenApiObject($area);

        return isset($api->components->schemas->{$name});
    }

    protected function getModel(string $name, string $area = 'default'): \stdClass
    {
        $api = $this->getOpenApiObject($area);
        static::assertTrue(isset($api->components->schemas->{$name}), \sprintf('Model "%s" does not exist.', $name));

        return $api->components->schemas->{$name};
    }

    protected function getOperation(string $path, string $method, string $area = 'default'): \stdClass
    {
        $pathItem = $this->getPath($path, $area);

        self::assertTrue(
            isset($pathItem->{$method}),
            \sprintf('Operation "%s" for path "%s" does not exist', $method, $path)
        );

        return $pathItem->{$method};
    }

    protected function getOperationResponse(\stdClass $operation, int|string $response): \stdClass
    {
        $this->assertHasResponse($response, $operation);

        return $operation->responses->{$response};
    }

    protected function getProperty(\stdClass $schema, string $property): \stdClass
    {
        $this->assertHasProperty($property, $schema);

        return $schema->properties->{$property};
    }

    protected function getParameter(\stdClass $operation, string $name, string $in): \stdClass
    {
        $this->assertHasParameter($name, $in, $operation);
        $parameters = array_filter($operation->parameters ?? [], static function (\stdClass $parameter) use ($name, $in) {
            return ($parameter->name ?? null) === $name && ($parameter->in ?? null) === $in;
        });

        return array_values($parameters)[0];
    }

    protected function getPath(string $path, string $area = 'default'): \stdClass
    {
        $api = $this->getOpenApiObject($area);
        self::assertHasPath($path, $api);

        return $api->paths->{$path};
    }

    public function assertHasPath(string $path, \stdClass $api): void
    {
        static::assertContains(
            $path,
            array_keys((array) ($api->paths ?? [])),
            \sprintf('Failed asserting that path "%s" does exist.', $path)
        );
    }

    public function assertNotHasPath(string $path, \stdClass $api): void
    {
        static::assertNotContains(
            $path,
            array_keys((array) ($api->paths ?? [])),
            \sprintf('Failed asserting that path "%s" does not exist.', $path)
        );
    }

    public function assertHasResponse(int|string $responseCode, \stdClass $operation): void
    {
        static::assertContains(
            (string) $responseCode,
            array_map('strval', array_keys((array) ($operation->responses ?? []))),
            \sprintf('Failed asserting that response "%s" does exist.', $responseCode)
        );
    }

    public function assertHasParameter(string $name, string $in, \stdClass $operation): void
    {
        $parameters = array_filter($operation->parameters ?? [], static function (\stdClass $parameter) use ($name, $in) {
            return ($parameter->name ?? null) === $name && ($parameter->in ?? null) === $in;
        });

        static::assertNotEmpty(
            $parameters,
            \sprintf('Failed asserting that parameter "%s" in "%s" does exist.', $name, $in)
        );
    }

    public function assertNotHasParameter(string $name, string $in, \stdClass $operation): void
    {
        $parameters = array_filter($operation->parameters ?? [], static function (\stdClass $parameter) use ($name, $in) {
            return ($parameter->name ?? null) === $name && ($parameter->in ?? null) === $in;
        });

        static::assertEmpty(
            $parameters,
            \sprintf('Failed asserting that parameter "%s" in "%s" does not exist.', $name, $in)
        );
    }

    public function assertHasProperty(string $property, \stdClass $schema): void
    {
        static::assertContains(
            $property,
            array_keys((array) ($schema->properties ?? [])),
            \sprintf('Failed asserting that property "%s" does exist.', $property)
        );
    }

    public function assertNotHasProperty(string $property, \stdClass $schema): void
    {
        static::assertNotContains(
            $property,
            array_keys((array) ($schema->properties ?? [])),
            \sprintf('Failed asserting that property "%s" does not exist.', $property)
        );
    }
}
