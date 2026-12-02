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

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Yaml\Yaml;

class SwaggerUiTest extends WebTestCase
{
    /**
     * @var KernelBrowser
     */
    private $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient([], ['HTTP_HOST' => 'api.example.com', 'PHP_SELF' => '/app_dev.php/default/docs', 'SCRIPT_FILENAME' => '/var/www/app/web/app_dev.php']);
    }

    public function testSwaggerUi(): void
    {
        $crawler = $this->client->request('GET', '/app_dev.php/default/docs');

        $response = $this->client->getResponse();
        self::assertEquals(200, $response->getStatusCode());
        self::assertEquals('UTF-8', $response->getCharset());
        self::assertEquals('text/html; charset=UTF-8', $response->headers->get('Content-Type'));

        $expected = json_decode(json_encode($this->getOpenApiDefinition(), \JSON_THROW_ON_ERROR), true);
        $expected['servers'] = [
            ['url' => 'http://api.example.com/app_dev.php'],
        ];

        self::assertEquals($expected, json_decode($crawler->filterXPath('//script[@id="swagger-data"]')->text(), true)['spec']);
    }

    public function testRedocly(): void
    {
        $crawler = $this->client->request('GET', '/app_dev.php/default/redocly/docs');

        $response = $this->client->getResponse();
        self::assertEquals(200, $response->getStatusCode());
        self::assertEquals('UTF-8', $response->getCharset());
        self::assertEquals('text/html; charset=UTF-8', $response->headers->get('Content-Type'));

        $expected = json_decode(json_encode($this->getOpenApiDefinition(), \JSON_THROW_ON_ERROR), true);
        $expected['servers'] = [
            ['url' => 'http://api.example.com/app_dev.php'],
        ];

        self::assertCount(1, $crawler->filterXPath('//script[@src="/bundles/nelmioapidoc/redocly/redoc.standalone.js"]'));
        self::assertEquals($expected, json_decode($crawler->filterXPath('//script[@id="swagger-data"]')->text(), true)['spec']);
    }

    public function testScalar(): void
    {
        $crawler = $this->client->request(Request::METHOD_GET, '/app_dev.php/default/scalar/docs');

        $response = $this->client->getResponse();
        self::assertEquals(Response::HTTP_OK, $response->getStatusCode());
        self::assertEquals('UTF-8', $response->getCharset());
        self::assertEquals('text/html; charset=UTF-8', $response->headers->get('Content-Type'));

        $expected = json_decode(json_encode($this->getOpenApiDefinition(), \JSON_THROW_ON_ERROR), true);
        $expected['servers'] = [
            ['url' => 'http://api.example.com/app_dev.php'],
        ];

        self::assertCount(1, $crawler->filterXPath('//script[@src="/bundles/nelmioapidoc/scalar/scalar.standalone.js"]'));
        self::assertCount(1, $crawler->filterXPath('//div[@id="scalar-api-reference"]'));
        self::assertEquals($expected, json_decode($crawler->filterXPath('//script[@id="scalar-api-reference-data"]')->text(), true));

        // "api-reference" is reserved by Scalar's standalone bundle for its legacy auto-init,
        $html = (string) $response->getContent();
        self::assertStringNotContainsString('id="api-reference"', $html);
    }

    public function testApiPlatformSwaggerUi(): void
    {
        $crawler = $this->client->request('GET', '/app_dev.php/test/docs');

        $response = $this->client->getResponse();
        self::assertEquals(200, $response->getStatusCode());
        self::assertEquals('text/html; charset=UTF-8', $response->headers->get('Content-Type'));

        $expected = json_decode(json_encode($this->getOpenApiDefinition('test'), \JSON_THROW_ON_ERROR), true);
        $expected['servers'] = [
            ['url' => 'http://api.example.com/app_dev.php'],
        ];

        self::assertEquals($expected, json_decode($crawler->filterXPath('//script[@id="swagger-data"]')->text(), true)['spec']);
    }

    public function testJsonDocs(): void
    {
        $this->client->request('GET', '/app_dev.php/default/docs.json');

        $response = $this->client->getResponse();
        self::assertEquals(200, $response->getStatusCode());
        self::assertEquals('application/json', $response->headers->get('Content-Type'));

        $expected = json_decode(json_encode($this->getOpenApiDefinition(), \JSON_THROW_ON_ERROR), true);
        $expected['servers'] = [
            ['url' => 'http://api.example.com/app_dev.php'],
        ];

        self::assertEquals($expected, json_decode($response->getContent(), true));
    }

    public function testInvalidJsonArea(): void
    {
        $this->client->request('GET', '/app_dev.php/nonexistent/docs.json');

        $response = $this->client->getResponse();
        self::assertEquals(400, $response->getStatusCode());
    }

    public function testYamlDocs(): void
    {
        $this->client->request('GET', '/app_dev.php/default/docs.yaml');

        $response = $this->client->getResponse();
        self::assertEquals(200, $response->getStatusCode());
        self::assertEquals('text/x-yaml; charset=UTF-8', $response->headers->get('Content-Type'));

        // the servers go right after the info, where they are in the document
        $spec = [];
        foreach ($this->getOpenApiDefinition() as $key => $value) {
            $spec[$key] = $value;
            if ('info' === $key) {
                $spec['servers'] = [['url' => 'http://api.example.com/app_dev.php']];
            }
        }
        $expected = Yaml::dump(json_decode(json_encode($spec, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR)), 10, 2, Yaml::DUMP_OBJECT_AS_MAP | Yaml::DUMP_EMPTY_ARRAY_AS_SEQUENCE);

        self::assertEquals($expected, $response->getContent());
    }
}
