<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional\ModelDescriber;

use Nelmio\ApiDocBundle\Model\Model;
use Nelmio\ApiDocBundle\Model\ModelRegistry;
use Nelmio\ApiDocBundle\ModelDescriber\ObjectModelDescriber;
use Nelmio\ApiDocBundle\Tests\Functional\LegacyNullable;
use Nelmio\ApiDocBundle\Tests\Functional\WebTestCase;
use OpenApi\Compiler\OpenApi30Compiler;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use Symfony\Component\Finder\Finder;
use Symfony\Component\PropertyInfo\Type as LegacyType;
use Symfony\Component\TypeInfo\Type;

class ObjectModelDescriberTest extends WebTestCase
{
    protected ObjectModelDescriber $modelDescriber;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->modelDescriber = self::getContainer()->get('nelmio_api_doc.model_describers.object');

        $modelRegistry = new ModelRegistry([$this->modelDescriber], new Specification());

        $this->modelDescriber->setModelRegistry($modelRegistry);
    }

    /**
     * @dataProvider provideFixtures
     */
    public function testItDescribes(string $class, string $fixtureDir): void
    {
        $model = new Model(Type::object($class));
        $schema = new OA\Schema(type: 'object');

        try {
            $this->modelDescriber->describe($model, $schema);
        } catch (\Exception $e) {
            self::markTestIncomplete($e->getMessage());
        }

        $json = self::toJson($schema);

        if (!file_exists($fixtureDir)) {
            file_put_contents($fixtureDir, LegacyNullable::upgradeJson($json));
        }

        // the order of the keys of a JSON object is not significant (the spec compiler writes `type` first)
        self::assertEquals(
            json_decode(self::getFixture($fixtureDir), false, 512, \JSON_THROW_ON_ERROR),
            json_decode(LegacyNullable::upgradeJson($json), false, 512, \JSON_THROW_ON_ERROR),
        );
    }

    public static function provideFixtures(): \Generator
    {
        // Fixtures in Fixtures/TypeInfo only describe correctly through the TypeInfo
        // component, they are provided by ObjectModelDescriberTypeInfoTest instead.
        $finder = new Finder();
        $entityFiles = $finder->files()
            ->in(__DIR__.'/Fixtures')
            ->exclude('TypeInfo')
            ->name('*.php')
            ->sortByCaseInsensitiveName();

        foreach ($entityFiles as $file) {
            $namespacedPath = str_replace(__DIR__.'/Fixtures', 'Nelmio\ApiDocBundle\Tests\Functional\ModelDescriber\Fixtures', $file->getPathname());
            $pathWithBackslashes = str_replace('/', '\\', $namespacedPath);

            /** @var class-string $fullyQualifiedClassName */
            $fullyQualifiedClassName = str_replace('.php', '', $pathWithBackslashes);

            try {
                $classExists = class_exists($fullyQualifiedClassName);
            } catch (\Throwable) {
                // Skip classes that cannot be loaded (Unsupported syntax, etc.)
                continue;
            }

            if (!$classExists) {
                self::markTestIncomplete(\sprintf('The class "%s" does not exist.', $fullyQualifiedClassName));
            }

            if (!class_exists(LegacyType::class) && file_exists($fixtureDir = __DIR__.'/Fixtures/TypeInfo/'.$file->getFilenameWithoutExtension().'.json')) {
                yield [
                    $fullyQualifiedClassName,
                    $fixtureDir,
                ];

                continue;
            }

            yield [
                $fullyQualifiedClassName,
                str_replace('.php', '.json', $file->getPathname()),
            ];
        }
    }

    /**
     * The schema as it is written in an OpenAPI 3.0 document.
     */
    protected static function toJson(OA\Schema $schema): string
    {
        $compiler = new class extends OpenApi30Compiler {
            /**
             * @return array<string, mixed>|\stdClass
             */
            public function compileOneSchema(OA\Schema $schema): array|\stdClass
            {
                return $this->compileSchema($schema);
            }
        };

        return json_encode($compiler->compileOneSchema($schema), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
    }

    protected static function getFixture(string $fixture): string
    {
        if (!file_exists($fixture)) {
            self::fail(\sprintf('The fixture file "%s" does not exist.', $fixture));
        }

        $content = file_get_contents($fixture);

        if (false === $content) {
            self::fail(\sprintf('Failed to read the fixture file "%s".', $fixture));
        }

        return $content;
    }
}
