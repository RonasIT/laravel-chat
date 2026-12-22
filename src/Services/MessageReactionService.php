<?php

namespace RonasIT\Chat\Services;

use RonasIT\Chat\Repositories\MessageReactionRepository;
use RonasIT\Support\Services\EntityService;

/**
 * @mixin MessageReactionRepository
 *
 * @property MessageReactionRepository $repository
 */
class MessageReactionService extends EntityService
{
    public function __construct()
    {
        $this->setRepository(MessageReactionRepository::class);
    }
}
