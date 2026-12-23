<?php

namespace RonasIT\Chat\Http\Requests\Messages;

use RonasIT\Chat\Contracts\Requests\UnreactMessageRequestContract;
use RonasIT\Chat\Services\MessageReactionService;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UnreactMessageRequest extends BaseMessageRequest implements UnreactMessageRequestContract
{
    public function validateResolved(): void
    {
        $this->init();

        $this->checkMessageExists();

        parent::validateResolved();

        $this->checkMessageReacted();
    }

    protected function checkMessageReacted(): void
    {
        $isReacted = app(MessageReactionService::class)->exists([
            'message_id' => $this->message->id,
            'member_id' => $this->user()->id,
        ]);

        if (!$isReacted) {
            throw new ConflictHttpException(__('chat::validation.custom.message_not_reacted'));
        }
    }
}
