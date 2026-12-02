<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Un mensaje del chat: del cliente o del asistente. */
class AiMessage extends Model
{
    protected $guarded = [];

    protected $casts = ['productos' => 'array'];

    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(AiFeedback::class);
    }
}
