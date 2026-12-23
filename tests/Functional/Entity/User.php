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

use OpenApi\Spec as OAS;

/**
 * @author Guilhem N. <egetick@gmail.com>
 */
class User
{
    /**
     * @var int
     */
    #[OAS\Property(schema: new OAS\Schema(description: 'User id', readOnly: true, title: 'userid', default: null))]
    private $id;

    #[OAS\Property(schema: new OAS\Schema(type: 'string', readOnly: false))]
    private $email;

    /**
     * User Roles Comment.
     *
     * @var list<string>
     */
    #[OAS\Property(schema: new OAS\Schema(description: 'User roles', title: 'roles', example: '["ADMIN","SUPERUSER"]', default: ['user']))]
    private $roles;

    /**
     * User Location.
     */
    #[OAS\Property(schema: new OAS\Schema(type: 'string'))]
    private $location;

    /**
     * @var int
     */
    #[OAS\Property(schema: new OAS\Schema(type: 'string'))]
    private $friendsNumber;

    /**
     * @var float
     */
    #[OAS\Property(schema: new OAS\Schema(default: 0.0))]
    private $money;

    /**
     * @var \DateTime
     */
    #[OAS\Property(property: 'creationDate')]
    private $createdAt;

    /**
     * @var list<User>
     */
    private $users;

    /**
     * @var User|null
     */
    private $friend;

    /**
     * @var list<User>|null
     */
    private $friends;

    /**
     * @var string
     */
    #[OAS\Property(schema: new OAS\Schema(enum: ['disabled', 'enabled']))]
    private $status;

    /**
     * @var \DateTimeInterface
     */
    private $dateAsInterface;

    public function setMoney(float $money): void
    {
        $this->money = $money;
    }

    #[OAS\Property(schema: new OAS\Schema(example: 1))]
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setEmail($email): void
    {
        $this->email = $email;
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function setLocation(string $location): void
    {
    }

    public function setFriendsNumber(int $friendsNumber): void
    {
        $this->friendsNumber = $friendsNumber;
    }

    public function setCreatedAt(\DateTime $createAt): void
    {
    }

    public function setUsers(array $users): void
    {
    }

    public function setFriend(?self $friend = null): void
    {
    }

    public function setFriends(array $friends = []): void
    {
    }

    public function setDummy(Dummy $dummy): void
    {
    }

    public function setStatus(string $status): void
    {
    }

    public function getDateAsInterface(): \DateTimeInterface
    {
        return $this->dateAsInterface;
    }

    public function setDateAsInterface(\DateTimeInterface $dateAsInterface): void
    {
        $this->dateAsInterface = $dateAsInterface;
    }
}
