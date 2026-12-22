<?php

namespace RonasIT\Chat\Http\Requests\Messages;

use RonasIT\Chat\Contracts\Models\MessageModelContract;
use RonasIT\Chat\Contracts\Requests\SearchMessagesRequestContract;
use RonasIT\Support\Http\BaseRequest;

class SearchMessagesRequest extends BaseRequest implements SearchMessagesRequestContract
{
    public function rules(): array
    {
        return [
            'page' => 'integer',
            'per_page' => 'integer',
            'all' => 'integer',
            'query' => 'nullable|string',
            'order_by' => 'string|in:' . $this->getOrderableFields(app()->getAlias(MessageModelContract::class)),
            'desc' => 'boolean',
            'conversation_id' => 'integer',
            'with_conversation_identity' => 'boolean',
            'with' => 'array',
            'with.*' => 'string|required|in:' . $this->getAvailableRelations(),
        ];
    }

    protected function getAvailableRelations(): string
    {
        return implode(',', [
            'conversation',
            'conversation.cover',
            'sender',
            'attachment',
            'reactions.user',
        ]);
    }
}
