<?php

namespace RonasIT\Chat\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RonasIT\Chat\Contracts\Notifications\MessageCreatedNotificationContract;
use RonasIT\Chat\Contracts\Notifications\MessageUpdatedNotificationContract;
use RonasIT\Chat\Contracts\Services\ConversationServiceContract;
use RonasIT\Chat\Contracts\Services\MessageServiceContract;
use RonasIT\Chat\Models\Message;
use RonasIT\Chat\Repositories\MessageRepository;
use RonasIT\Support\Services\EntityService;

/**
 * @mixin MessageRepository
 *
 * @property MessageRepository $repository
 */
class MessageService extends EntityService implements MessageServiceContract
{
    public function __construct(
        protected readonly ConversationServiceContract $conversationService,
        protected readonly ReadMessageService $readMessageService,
        protected readonly MessageReactionService $messageReactionService,
    ) {
        $this->setRepository(MessageRepository::class);
    }

    public function withConversationIdentity(int $memberId): static
    {
        $this->repository->withConversationIdentity($memberId);

        return $this;
    }

    public function create(array $data): Model
    {
        $message = DB::transaction(function () use ($data) {
            $conversation = (Arr::has($data, 'recipient_id'))
                ? $this->conversationService->getOrCreatePrivate(Auth::id(), $data['recipient_id'])
                : $this->conversationService->find($data['conversation_id']);

            $message = $this->repository
                ->with('sender')
                ->create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => Auth::id(),
                    'text' => $data['text'],
                    'attachment_id' => Arr::get($data, 'attachment_id'),
                ]);

            $this->conversationService->update($conversation->id, ['last_updated_at' => Carbon::now()]);

            return $message;
        });

        $this->postCreateHook($message);

        return $message;
    }

    public function search(array $filters = []): LengthAwarePaginator
    {
        return $this
            ->searchQuery($filters)
            ->filterBy('conversation.members.member_id', 'member_id')
            ->getSearchResults();
    }

    public function pin(int $id): void
    {
        $message = $this
            ->with('conversation')
            ->find($id);

        $this->conversationService->pinMessage($message->conversation, $message->id);
    }

    public function unpin(int $id): void
    {
        $message = $this
            ->with('conversation')
            ->find($id);

        $this->conversationService->unpinMessage($message->conversation, $message->id);
    }

    public function react(int $id, string $emoji): void
    {
        $this->messageReactionService->set($id, Auth::id(), $emoji);

        $this->postReactionHook($id, $emoji);
    }

    public function unreact(int $id): void
    {
        $this->messageReactionService->delete([
            'message_id' => $id,
            'member_id' => Auth::id(),
        ]);

        $this->postReactionHook($id, null);
    }

    public function read(int $toID): void
    {
        $lastReadMessage = $this->find($toID);

        $unreadMessageIds = $this->getUnreadIdsByUser(
            conversationId: $lastReadMessage->conversation_id,
            toMessageId: $toID,
            memberId: Auth::id(),
        );

        if (empty($unreadMessageIds)) {
            return;
        }

        $this->readMessageService->insertOrIgnore(array_map(fn ($messageId) => [
            'message_id' => $messageId,
            'member_id' => Auth::id(),
        ], $unreadMessageIds));

        $this->postUpdateHook($lastReadMessage);
    }

    protected function sendUpdatedNotifications(Message $message, Collection $recipients): void
    {
        $this->sendNotifications($message, $recipients, MessageUpdatedNotificationContract::class);
    }

    protected function sendCreatedNotifications(Message $message, Collection $recipients): void
    {
        $this->sendNotifications($message, $recipients, MessageCreatedNotificationContract::class);
    }

    protected function sendNotifications(Message $message, Collection $recipients, string $notificationClass): void
    {
        $recipients->each(fn (Model $recipient) => $recipient->notify(app($notificationClass, [
            'messageId' => $message->id,
            'recipientId' => $recipient->id,
        ])));
    }

    protected function postUpdateHook(Message $message): void
    {
        $message->load('conversation.members');

        $this->sendUpdatedNotifications($message, $message->conversation->members);
    }

    protected function postReactionHook(int $id, ?string $emoji): void
    {
        $message = $this
            ->with('conversation.members')
            ->find($id);

        $message->conversation->members->each(fn (Model $recipient) => $recipient->notify(app(MessageUpdatedNotificationContract::class, [
            'messageId' => $message->id,
            'recipientId' => $recipient->id,
            'updatedReactionUserId' => Auth::id(),
            'updatedReactionEmoji' => $emoji,
        ])));
    }

    protected function postCreateHook(Message $message): void
    {
        $recipients = $message
            ->load('conversation.members')
            ->conversation
            ->members
            ->filter(fn ($member) => $member->id !== $message->sender_id);

        $this->sendCreatedNotifications($message, $recipients);

        $message->unsetRelation('conversation');
    }
}
