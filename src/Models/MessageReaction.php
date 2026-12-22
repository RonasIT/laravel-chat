<?php

namespace RonasIT\Chat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RonasIT\Support\Traits\ModelTrait;

class MessageReaction extends Model
{
    use ModelTrait;

    protected $fillable = [
        'message_id',
        'member_id',
        'emoji',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('chat.classes.user.model'), 'member_id');
    }
}
