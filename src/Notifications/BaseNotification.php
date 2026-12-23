<?php

namespace RonasIT\Chat\Notifications;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\WithoutRelations;
use RonasIT\Chat\Contracts\Notifications\NotificationContract;

#[WithoutRelations]
abstract class BaseNotification extends Notification implements NotificationContract
{
    use Queueable;

    // TODO: make the constructor properties of all notifications readonly after the minimum PHP version is raised to 8.4, on PHP 8.3 a queued notification cannot restore them https://www.php.net/manual/en/language.oop5.properties.php#language.oop5.properties.readonly-properties
    public function __construct(
        protected int $recipientId,
    ) {
        $this->afterCommit();
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("chat.{$this->recipientId}")];
    }

    public function via($notifiable): array
    {
        return config('chat.default_channels');
    }
}
