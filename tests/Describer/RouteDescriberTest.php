<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Describer;

use Nelmio\ApiDocBundle\Describer\RouteDescriber;
use Nelmio\ApiDocBundle\RouteDescriber\RouteDescriberInterface;
use Nelmio\ApiDocBundle\Util\ControllerReflector;
use OpenApi\Specification;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class RouteDescriberTest extends AbstractDescriberTestCase
{
    private RouteCollection $routes;

    /**
     * @var MockObject&RouteDescriberInterface
     */
    private RouteDescriberInterface $routeDescriber;

    public function testIgnoreWhenNoController(): void
    {
        $this->routes->add('foo', new Route('foo'));
        $this->routeDescriber->expects(self::never())
            ->method('describe');

        self::assertEquals(self::compile(new Specification()), self::compile($this->getOpenApiDoc()));
    }

    protected function setUp(): void
    {
        $this->routeDescriber = $this->createMock(RouteDescriberInterface::class);
        $this->routes = new RouteCollection();
        $this->describer = new RouteDescriber(
            $this->routes,
            new ControllerReflector(new Container()),
            [$this->routeDescriber]
        );
    }
}
