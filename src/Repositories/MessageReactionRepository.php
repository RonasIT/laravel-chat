<?php

namespace RonasIT\Chat\Repositories;

use RonasIT\Chat\Models\MessageReaction;
use RonasIT\Support\Repositories\BaseRepository;

/**
 * @property MessageReaction $model
 */
class MessageReactionRepository extends BaseRepository
{
    public function __construct()
    {
        $this->setModel(MessageReaction::class);
    }

    public function set(int $messageId, int $memberId, string $emoji): void
    {
        // TODO: use native upsert method from the Laravel-Helpers package after it will be implemented
        $this->model->upsert(
            values: [
                'message_id' => $messageId,
                'member_id' => $memberId,
                'emoji' => $emoji,
            ],
            uniqueBy: ['message_id', 'member_id'],
            update: ['emoji'],
        );
    }
}
