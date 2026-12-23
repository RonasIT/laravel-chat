<?php

namespace RonasIT\Chat\Notifications;

use Illuminate\Notifications\Messages\BroadcastMessage;
use RonasIT\Chat\Contracts\Notifications\MessageUpdatedNotificationContract;
use RonasIT\Chat\Contracts\Notifications\Resources\Broadcast\MessageResourceContract;
use RonasIT\Chat\Contracts\Services\MessageServiceContract;
use RonasIT\Chat\Enums\BroadcastNotificationTypeEnum;
use RonasIT\Chat\Services\MessageReactionService;

class MessageUpdatedNotification extends BaseMessageNotification implements MessageUpdatedNotificationContract
{
    public function __construct(
        int $messageId,
        int $recipientId,
        protected readonly ?int $reactedMemberId = null,
    ) {
        parent::__construct($messageId, $recipientId);
    }

    public function toBroadcast(): BroadcastMessage
    {
        $message = app(MessageServiceContract::class)
            ->with('sender')
            ->find($this->messageId);

        return new BroadcastMessage([
            'data' => [
                ...app(MessageResourceContract::class, ['resource' => $message])->jsonSerialize(),
                'reaction_update' => $this->getReactionUpdate(),
            ],
        ]);
    }

    public function broadcastAs(): string
    {
        return BroadcastNotificationTypeEnum::MessageUpdated->value;
    }

    protected function getReactionUpdate(): ?array
    {
        if (!isset($this->reactedMemberId)) {
            return null;
        }

        $reaction = app(MessageReactionService::class)->first([
            'message_id' => $this->messageId,
            'member_id' => $this->reactedMemberId,
        ]);

        return [
            'user_id' => $this->reactedMemberId,
            'emoji' => $reaction?->emoji,
        ];
    }
}
