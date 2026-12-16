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
use Symfony\Component\Validator\Constraints as Assert;

class InheritedPrivatePropertyParent
{
    #[Assert\Length(max: 16)]
    #[OA\Property(description: 'The revision label.')]
    private string $revision = '';

    public function getRevision(): string
    {
        return $this->revision;
    }

    public function setRevision(string $revision): void
    {
        $this->revision = $revision;
    }
}
