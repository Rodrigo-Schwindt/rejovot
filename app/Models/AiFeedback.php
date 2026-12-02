<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Like/Dislike del cliente sobre una respuesta. En el dislike, la respuesta esperada. */
class AiFeedback extends Model
{
    protected $table = 'ai_feedback';

    protected $guarded = [];

    protected $casts = ['aprobado' => 'boolean'];

    public function mensaje(): BelongsTo
    {
        return $this->belongsTo(AiMessage::class, 'ai_message_id');
    }
}
