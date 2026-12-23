<?php

namespace RonasIT\Chat\Tests\Support;

use RonasIT\Chat\Notifications\MessageUpdatedNotification;

class CustomMessageUpdatedNotification extends MessageUpdatedNotification
{
    public function __construct(int $messageId, int $recipientId)
    {
        parent::__construct($messageId, $recipientId);
    }
}
