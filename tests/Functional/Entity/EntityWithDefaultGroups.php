<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\Tests\Functional\Entity;

use Symfony\Component\Serializer\Attribute\Groups;

class EntityWithDefaultGroups
{
    public int $ungrouped;

    #[Groups(['Default'])]
    public int $default;

    #[Groups(['details'])]
    public string $details;

    #[Groups(['other'])]
    public string $other;

    public ?EntityWithDefaultGroupsNested $nested;
}
