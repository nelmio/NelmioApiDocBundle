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

use Nelmio\ApiDocBundle\Describer\DescriberInterface;
use Nelmio\ApiDocBundle\OpenApiBuilder;
use Nelmio\ApiDocBundle\Tests\DescribesSpecification;
use OpenApi\Specification;
use PHPUnit\Framework\TestCase;

abstract class AbstractDescriberTestCase extends TestCase
{
    /** @var DescriberInterface */
    protected $describer;

    protected function getOpenApiDoc(): Specification
    {
        $specification = new Specification();
        $this->describer->describe($specification);

        return $specification;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function compile(Specification $specification): array
    {
        return (new OpenApiBuilder())->build(DescribesSpecification::from($specification));
    }
}
