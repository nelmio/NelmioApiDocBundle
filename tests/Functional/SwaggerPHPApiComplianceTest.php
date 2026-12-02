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

class SwaggerPHPApiComplianceTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        static::createClient([], ['HTTP_HOST' => 'api.example.com']);
    }

    /**
     * The whole document is written for one OpenAPI version: the classic model checked that every
     * annotation shared the root context (and so its version), the spec model compiles the document
     * at once for the version of the document.
     */
    public function testAllContextsCopyRoot(): void
    {
        $openApi = $this->getOpenApiDefinition();

        self::assertSame('3.0.0', $openApi['openapi']);

        // a list of types (such as `["string", "null"]`) only exists from OpenAPI 3.1
        $typeLists = [];
        $walk = static function (mixed $node, string $path) use (&$walk, &$typeLists): void {
            if (!\is_array($node)) {
                return;
            }

            // a property named `type` is not a list of types
            if (\is_array($node['type'] ?? null) && array_is_list($node['type']) && [] !== $node['type'] && !str_ends_with($path, '/properties')) {
                $typeLists[] = $path;
            }

            foreach ($node as $key => $value) {
                $walk($value, $path.'/'.$key);
            }
        };
        $walk(json_decode(json_encode($openApi, \JSON_THROW_ON_ERROR), true), '#');

        self::assertSame([], $typeLists);
    }
}
