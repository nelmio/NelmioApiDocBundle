<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional\ModelDescriber\Fixtures;

use OpenApi\Attributes as OA;

class InheritedPrivatePropertyShadowed extends InheritedPrivatePropertyParent
{
    #[OA\Property(description: 'The overridden revision label.')]
    private string $revision = 'B1';

    public function getRevision(): string
    {
        return $this->revision;
    }
}
