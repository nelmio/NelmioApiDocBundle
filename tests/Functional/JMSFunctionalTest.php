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

use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpKernel\KernelInterface;

#[Group('jms-serializer')]
#[Group('hateoas')]
class JMSFunctionalTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        static::createClient([], ['HTTP_HOST' => 'api.example.com']);
    }

    public function testModelPictureDocumentation(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id' => [
                    'type' => 'integer',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSPicture'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'only_direct_picture_mini' => [
                    'type' => 'integer',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSPicture_mini'), \JSON_THROW_ON_ERROR), true));
    }

    public function testModeChatDocumentation(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id' => [
                    'type' => 'integer',
                ],
                'members' => [
                    'items' => [
                        '$ref' => '#/components/schemas/JMSChatUser',
                    ],
                    'type' => 'array',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSChat'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'picture' => [
                    '$ref' => '#/components/schemas/JMSPicture',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSChatUser'), \JSON_THROW_ON_ERROR), true));
    }

    public function testModelDocumentation(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id' => [
                    'type' => 'integer',
                    'description' => 'User id',
                    'readOnly' => true,
                    'title' => 'userid',
                    'example' => 1,
                    'default' => null,
                ],
                'daysOnline' => [
                    'type' => 'integer',
                    'default' => 0,
                    'minimum' => 1,
                    'maximum' => 300,
                ],
                'email' => [
                    'type' => 'string',
                    'readOnly' => false,
                ],
                'roles' => [
                    'type' => 'array',
                    'title' => 'roles',
                    'example' => '["ADMIN","SUPERUSER"]',
                    'items' => ['type' => 'string'],
                    'default' => ['user'],
                    'description' => 'Roles list',
                ],
                'location' => [
                    'type' => 'string',
                    'title' => 'User Location.',
                ],
                'friendsNumber' => [
                    'type' => 'string',
                    'maxLength' => 100,
                    'minLength' => 1,
                ],
                'friends' => [
                    'type' => 'array',
                    'items' => [
                        '$ref' => '#/components/schemas/User',
                    ],
                ],
                'indexed_friends' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        '$ref' => '#/components/schemas/User',
                    ],
                ],
                'favorite_dates' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        'type' => 'string',
                        'format' => 'date-time',
                    ],
                ],
                'custom_date' => [
                    'type' => 'string',
                    'format' => 'date-time',
                ],
                'best_friend' => [
                    '$ref' => '#/components/schemas/User',
                ],
                'not_null_friend' => [
                    '$ref' => '#/components/schemas/User',
                ],
                'status' => [
                    'type' => 'string',
                    'title' => 'Whether this user is enabled or disabled.',
                    'description' => 'Only enabled users may be used in actions.',
                    'enum' => ['disabled', 'enabled'],
                ],
                'virtual_type1' => [
                    'title' => 'JMS custom types handled via Custom Type Handlers.',
                    'oneOf' => [['$ref' => '#/components/schemas/VirtualTypeClassDoesNotExistsHandlerDefined']],
                ],
                'virtual_type2' => [
                    'title' => 'JMS custom types handled via Custom Type Handlers.',
                    'oneOf' => [['$ref' => '#/components/schemas/VirtualTypeClassDoesNotExistsHandlerNotDefined']],
                ],
                'last_update' => [
                    'type' => 'string',
                    'format' => 'date',
                ],
                'lat_lon_history' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'number',
                            'format' => 'float',
                        ],
                    ],
                ],
                'free_form_object_without_type' => [
                    'type' => 'object',
                    'additionalProperties' => true,
                ],
                'free_form_object' => [
                    'type' => 'object',
                    'additionalProperties' => true,
                ],
                'deep_object' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        'type' => 'object',
                        'additionalProperties' => [
                            'type' => 'string',
                            'format' => 'date-time',
                        ],
                    ],
                ],
                'deep_object_with_items' => [
                    'type' => 'object',
                    'additionalProperties' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'string',
                            'format' => 'date-time',
                        ],
                    ],
                ],
                'deep_free_form_object_collection' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'additionalProperties' => true,
                        ],
                    ],
                ],
                'long' => [
                    'type' => 'string',
                ],
                'short' => [
                    'type' => 'integer',
                ],
            ],
            'required' => ['not_null_friend'],
        ], json_decode(json_encode($this->getModel('JMSUser'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
        ], json_decode(json_encode($this->getModel('VirtualTypeClassDoesNotExistsHandlerNotDefined'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'custom_prop' => [
                    'type' => 'string',
                ],
            ],
        ], json_decode(json_encode($this->getModel('VirtualTypeClassDoesNotExistsHandlerDefined'), \JSON_THROW_ON_ERROR), true));
    }

    public function testModelComplexDualDocumentation(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id' => [
                    'type' => 'integer',
                ],
                'complex' => [
                    '$ref' => '#/components/schemas/JMSComplexDefault',
                ],
                'user' => [
                    '$ref' => '#/components/schemas/JMSUser',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSDualComplex'), \JSON_THROW_ON_ERROR), true));
    }

    public function testNestedGroups(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'living' => ['$ref' => '#/components/schemas/JMSChatLivingRoom'],
                'dining' => ['$ref' => '#/components/schemas/JMSChatRoom'],
            ],
        ], json_decode(json_encode($this->getModel('JMSChatFriend'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id1' => ['type' => 'integer'],
                'id3' => ['type' => 'integer'],
            ],
        ], json_decode(json_encode($this->getModel('JMSChatRoom'), \JSON_THROW_ON_ERROR), true));
    }

    public function testModelComplexDocumentation(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer'],
                'user' => ['$ref' => '#/components/schemas/JMSUser'],
                'name' => ['type' => 'string'],
                'virtual' => ['$ref' => '#/components/schemas/JMSUser'],
                'virtual_friend' => ['$ref' => '#/components/schemas/JMSUser'],
            ],
            'required' => [
                'id',
                'user',
            ],
        ], json_decode(json_encode($this->getModel('JMSComplex'), \JSON_THROW_ON_ERROR), true));
    }

    public function testYamlConfig(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id' => [
                    'type' => 'integer',
                ],
                'email' => [
                    'type' => 'string',
                ],
                'virtualprop' => [
                    'type' => 'string',
                ],
            ],
        ], json_decode(json_encode($this->getModel('VirtualProperty'), \JSON_THROW_ON_ERROR), true));
    }

    public function testNoCollisionsAreGenerated(): void
    {
        self::assertFalse($this->hasModel('JMSComplex2'));
        self::assertFalse($this->hasModel('JMSUser2'));
        self::assertFalse($this->hasModel('JMSChatRoom2'));
        self::assertFalse($this->hasModel('JMSChatRoomUser2'));
        self::assertFalse($this->hasModel('JMSChatLivingRoom2'));

        self::assertFalse($this->hasModel('JMSPicture2'));
    }

    public function testNamingStrategyWithConstraints(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'beautifulName' => [
                    'type' => 'string',
                    'maxLength' => 10,
                    'minLength' => 3,
                    'default' => 'default',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSNamingStrategyConstraints'), \JSON_THROW_ON_ERROR), true));
    }

    public function testEnumSupport(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'id' => [
                    'type' => 'integer',
                ],
                'type' => [
                    '$ref' => '#/components/schemas/ArticleType81',
                ],
                'int_backed_type' => [
                    '$ref' => '#/components/schemas/ArticleType81IntBacked',
                ],
                'not_backed_type' => [
                    '$ref' => '#/components/schemas/ArticleType81NotBacked',
                ],
                'nullable_type' => [
                    '$ref' => '#/components/schemas/ArticleType81',
                ],
            ],
        ], json_decode(json_encode($this->getModel('Article81'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'string',
            'enum' => [
                'draft',
                'final',
            ],
        ], json_decode(json_encode($this->getModel('ArticleType81'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'string',
            'enum' => [
                'draft',
                'final',
            ],
        ], json_decode(json_encode($this->getModel('ArticleType81'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'string',
            'enum' => [
                'DRAFT',
                'FINAL',
            ],
        ], json_decode(json_encode($this->getModel('ArticleType812'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'enum_value' => [
                    '$ref' => '#/components/schemas/ArticleType81',
                ],
                'enum_values' => [
                    'type' => 'array',
                    'items' => [
                        '$ref' => '#/components/schemas/ArticleType81',
                    ],
                ],
                'enum_name' => [
                    '$ref' => '#/components/schemas/ArticleType812',
                ],
                'enum_names' => [
                    'type' => 'array',
                    'items' => [
                        '$ref' => '#/components/schemas/ArticleType812',
                    ],
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSEnum'), \JSON_THROW_ON_ERROR), true));
    }

    public function testModeDiscriminatorMap(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'username' => [
                    'type' => 'string',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSManager'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'username' => [
                    'type' => 'string',
                ],
                'admin_title' => [
                    'type' => 'string',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSAdministrator'), \JSON_THROW_ON_ERROR), true));

        self::assertEquals([
            'oneOf' => [
                ['$ref' => '#/components/schemas/JMSManager'],
                ['$ref' => '#/components/schemas/JMSAdministrator'],
            ],
            'discriminator' => [
                'propertyName' => 'type',
                'mapping' => [
                    'manager' => '#/components/schemas/JMSManager',
                    'administrator' => '#/components/schemas/JMSAdministrator',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSAbstractUser'), \JSON_THROW_ON_ERROR), true));
    }

    public function testIgnoredProperty(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'regular_property' => [
                    'type' => 'string',
                ],
            ],
        ], json_decode(json_encode($this->getModel('JMSIgnoredProperty'), \JSON_THROW_ON_ERROR), true));
    }

    /**
     * @param array<mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel(TestKernel::USE_JMS);
    }
}
