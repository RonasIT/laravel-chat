<?php

namespace RonasIT\Chat\Http\Resources;

use Illuminate\Http\Request;
use RonasIT\Support\Http\BaseResource;

class MessageReactionResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'emoji' => $this->resource->emoji,
            'user' => $this->whenLoaded('user'),
        ];
    }
}
