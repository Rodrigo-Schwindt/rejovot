<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una conversación del Asesor IA, identificada por la sesión del navegador. */
class AiConversation extends Model
{
    protected $guarded = [];

    protected $casts = ['ultimo_at' => 'datetime'];

    public function mensajes(): HasMany
    {
        return $this->hasMany(AiMessage::class)->orderBy('id');
    }

    public function operador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operador_id');
    }
}
