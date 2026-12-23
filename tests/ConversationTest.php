<?php

namespace RonasIT\Chat\Tests;

use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use RonasIT\Chat\Models\Conversation;
use RonasIT\Chat\Models\MessageReaction;
use RonasIT\Chat\Tests\Models\User;
use RonasIT\Chat\Tests\Support\ModelTestState;
use RonasIT\Chat\Tests\Support\TableTestState;

class ConversationTest extends TestCase
{
    protected static User $sender;
    protected static User $recipient;
    protected static User $someAuthUser;

    protected static ModelTestState $conversationState;
    protected static ModelTestState $messageReactionState;
    protected static TableTestState $conversationMemberState;

    public function setUp(): void
    {
        parent::setUp();

        self::$sender ??= User::find(1);
        self::$recipient ??= User::find(2);
        self::$someAuthUser ??= User::find(3);

        self::$conversationState = new ModelTestState(Conversation::class);
        self::$messageReactionState = new ModelTestState(MessageReaction::class);
        self::$conversationMemberState = new TableTestState('conversation_member');
    }

    public function testGetBySender()
    {
        $response = $this->actingAs(self::$sender)->json('get', '/conversations/1');

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_by_sender', $response->json());
    }

    public function testGetWithRelations()
    {
        $response = $this->actingAs(self::$sender)->json(
            method: 'get',
            uri: '/conversations/1',
            data: [
                'with' => [
                    'messages',
                    'creator',
                    'members',
                    'last_message',
                    'cover',
                    'pinned_messages',
                ],
                'with_count' => [
                    'members',
                ],
            ],
        );

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_with_relations', $response->json());
    }

    public function testGetByRecipient()
    {
        $response = $this->actingAs(self::$recipient)->json('get', '/conversations/1');

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_by_recipient', $response->json());
    }

    public function testGetPrivateConversationTitleWithEmptyFirstName(): void
    {
        $response = $this->actingAs(self::$recipient)->json('get', '/conversations/8');

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_empty_first_name', $response->json());
    }

    public function testGetPrivateConversationTitleWithEmptyFirstNameAndCustomSeparator(): void
    {
        Config::set('chat.classes.user.columns.full_name_separator', [' - ']);

        $response = $this->actingAs(self::$recipient)->json('get', '/conversations/8');

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_empty_first_name_custom_separator', $response->json());
    }

    public function testGetPrivateConversationTitleWithEmptyMiddleColumn(): void
    {
        Config::set('chat.classes.user.columns.full_name', ['first_name', 'last_name', 'email']);
        Config::set('chat.classes.user.columns.full_name_separator', [' ', ' - ']);

        $response = $this->actingAs(self::$recipient)->json('get', '/conversations/9');

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_empty_middle_column', $response->json());
    }

    public function testGetBySomeUser()
    {
        $response = $this->actingAs(self::$someAuthUser)->json('get', '/conversations/1');

        $response->assertForbidden();

        $response->assertJson(['message' => 'This action is unauthorized.']);
    }

    public function testGetNoAuth()
    {
        $response = $this->json('get', '/conversations/1');

        $response->assertUnauthorized();

        $response->assertJson(['message' => 'Unauthenticated.']);
    }

    public function testGetNotExists()
    {
        $response = $this->actingAs(self::$sender)->json('get', '/conversations/0');

        $response->assertNotFound();

        $response->assertJson(['message' => 'Conversation does not exist']);
    }

    public function testGetWithInvalidId(): void
    {
        $response = $this->actingAs(self::$sender)->json('get', '/conversations/abc');

        $response->assertNotFound();
    }

    public function testGetBetweenUsersIdBySender()
    {
        $response = $this->actingAs(self::$sender)->json('get', 'users/2/conversation');

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_between_users_by_sender', $response->json());
    }

    public function testGetBetweenUsersByRecipient()
    {
        $response = $this->actingAs(self::$recipient)->json('get', 'users/1/conversation');

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_between_users_by_recipient', $response->json());
    }

    public function testGetBetweenUsersIdWithRelations()
    {
        $response = $this->actingAs(self::$sender)->json('get', 'users/2/conversation', [
            'with' => [
                'messages',
                'creator',
                'members',
                'last_message',
                'cover',
                'pinned_messages',
            ],
            'with_count' => [
                'members',
            ],
        ]);

        $response->assertOk();

        $this->assertEqualsFixture('get_conversation_with_relations', $response->json());
    }

    public function testGetBetweenUsersWhoDontHaveConversations()
    {
        $response = $this->actingAs(self::$sender)->json('get', 'users/3/conversation');

        $response->assertNoContent();
    }

    public function testGetBetweenUsersWithInvalidUserId(): void
    {
        $response = $this->actingAs(self::$sender)->json('get', '/users/abc/conversation');

        $response->assertNotFound();
    }

    public function testGetBetweenAuthAndNoAuthUsers()
    {
        $response = $this->json('get', 'users/1/conversation');

        $response->assertUnauthorized();

        $response->assertJson(['message' => 'Unauthenticated.']);
    }

    public function testDeleteBySender()
    {
        $response = $this->actingAs(self::$sender)->json('delete', '/conversations/1');

        $response->assertNoContent();

        $this->assertBroadcastNotificationSent('delete_by_sender');

        self::$conversationState->assertChangesEqualsFixture('deleted');
        self::$conversationMemberState->assertChangesEqualsFixture('deleted');
        self::$messageReactionState->assertChangesEqualsFixture('deleted');
    }

    public function testDeleteByRecipient()
    {
        $response = $this->actingAs(self::$recipient)->json('delete', '/conversations/1');

        $this->assertBroadcastNotificationSent('delete_by_recipient');

        $response->assertNoContent();

        self::$conversationState->assertChangesEqualsFixture('deleted');
        self::$conversationMemberState->assertChangesEqualsFixture('deleted');
    }

    public function testDeleteBySomeUser()
    {
        $response = $this->actingAs(self::$someAuthUser)->json('delete', '/conversations/1');

        $response->assertForbidden();

        $response->assertJson(['message' => 'This action is unauthorized.']);

        self::$conversationState->assertNotChanged();
    }

    public function testDeleteNoAuth()
    {
        $response = $this->json('delete', '/conversations/1');

        $response->assertUnauthorized();

        $response->assertJson(['message' => 'Unauthenticated.']);

        self::$conversationState->assertNotChanged();
    }

    public function testDeleteNotExists()
    {
        $response = $this->actingAs(self::$sender)->json('delete', '/conversations/0');

        $response->assertNotFound();

        $response->assertJson(['message' => 'Conversation does not exist']);

        self::$conversationState->assertNotChanged();
    }

    public function testDeleteWithInvalidId(): void
    {
        $response = $this->actingAs(self::$sender)->json('delete', '/conversations/abc');

        $response->assertNotFound();

        self::$conversationState->assertNotChanged();
    }

    public function testDeleteGroupByCreator()
    {
        $response = $this->actingAs(self::$sender)->json('delete', '/conversations/6');

        $response->assertNoContent();

        $this->assertBroadcastNotificationSent('delete_group_by_creator');

        self::$conversationState->assertChangesEqualsFixture('deleted_group');
        self::$conversationMemberState->assertChangesEqualsFixture('deleted_group');
    }

    public function testDeleteGroupByNonCreator()
    {
        $response = $this->actingAs(self::$recipient)->json('delete', '/conversations/6');

        $response->assertForbidden();

        $response->assertJson(['message' => 'This action is unauthorized.']);

        self::$conversationState->assertNotChanged();
    }

    public static function getSearchFilters(): array
    {
        return [
            [
                'filter' => ['all' => true],
                'fixture' => 'search_all',
            ],
            [
                'filter' => [
                    'with' => [
                        'messages',
                        'creator',
                        'members',
                        'last_message',
                        'cover',
                        'pinned_messages',
                    ],
                    'with_count' => [
                        'members',
                    ],
                ],
                'fixture' => 'search_with_relations',
            ],
            [
                'filter' => [
                    'page' => 2,
                    'per_page' => 2,
                ],
                'fixture' => 'search_page_per_page',
            ],
            [
                'filter' => [
                    'order_by' => 'id',
                    'desc' => true,
                ],
                'fixture' => 'search_by_order_by_desc',
            ],
            [
                'filter' => [
                    'order_by' => 'last_updated_at',
                    'desc' => true,
                ],
                'fixture' => 'search_order_by_last_updated_at',
            ],
            [
                'filter' => ['with_unread_messages_count' => true],
                'fixture' => 'search_with_unread_messages_count',
            ],
            [
                'filter' => ['type' => 'private'],
                'fixture' => 'search_by_type_private',
            ],
            [
                'filter' => ['type' => 'group'],
                'fixture' => 'search_by_type_group',
            ],
            [
                'filter' => [
                    'type' => 'private',
                    'with' => ['cover'],
                ],
                'fixture' => 'search_private_with_overridden_fields',
            ],
        ];
    }

    #[DataProvider('getSearchFilters')]
    public function testSearch(array $filter, string $fixture)
    {
        $response = $this->actingAs(self::$sender)->json('get', '/conversations', $filter);

        $response->assertOk();

        $this->assertEqualsFixture($fixture, $response->json());
    }

    public function testSearchWithInvalidOrderBy()
    {
        $response = $this->actingAs(self::$sender)->json('get', '/conversations', [
            'order_by' => 'invalid_field',
        ]);

        $response->assertUnprocessable();
    }

    public static function getNotOrderableFilters(): array
    {
        return [
            [
                'filter' => ['order_by' => 'title'],
            ],
            [
                'filter' => ['order_by' => 'cover_id'],
            ],
            [
                'filter' => [
                    'type' => 'private',
                    'order_by' => 'title',
                ],
            ],
            [
                'filter' => [
                    'type' => 'group',
                    'order_by' => 'cover_id',
                ],
            ],
        ];
    }

    #[DataProvider('getNotOrderableFilters')]
    public function testSearchWithNotOrderableField(array $filter)
    {
        $response = $this->actingAs(self::$sender)->json('get', '/conversations', $filter);

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors(['order_by']);
    }

    public function testSearchGroupsOrderByTitle()
    {
        $response = $this->actingAs(self::$someAuthUser)->json('get', '/conversations', [
            'type' => 'group',
            'order_by' => 'title',
        ]);

        $response->assertOk();

        $this->assertEqualsFixture('search_groups_order_by_title', $response->json());
    }

    public function testSearchNoAuth()
    {
        $response = $this->json('get', '/conversations');

        $response->assertUnauthorized();

        $response->assertJson(['message' => 'Unauthenticated.']);
    }
}
