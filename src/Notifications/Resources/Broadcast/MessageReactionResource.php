<?php

namespace RonasIT\Chat\Notifications\Resources\Broadcast;

use RonasIT\Chat\Models\MessageReaction;

/**
 * @property MessageReaction $resource
 */
class MessageReactionResource extends BroadcastResource
{
    public function toArray(): array
    {
        return [
            'emoji' => $this->resource->emoji,
            'user' => $this->whenLoaded('user'),
        ];
    }
}
