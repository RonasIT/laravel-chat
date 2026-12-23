<?php

namespace RonasIT\Chat\Notifications\Resources\Broadcast;

class MessageReactionsCollectionResource extends BroadcastResourceCollection
{
    public string $collects = MessageReactionResource::class;
}
