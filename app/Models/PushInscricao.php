<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Aparelho em que a pessoa ativou as notificações no celular (Web Push). */
class PushInscricao extends Model
{
    protected $table = 'push_inscricoes';

    protected $fillable = ['user_id', 'endpoint', 'chave_p256dh', 'chave_auth', 'aparelho'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
