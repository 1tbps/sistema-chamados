<?php

namespace App\Models;

use App\Enums\AcaoEvento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Linha do histórico automático do chamado. */
class EventoChamado extends Model
{
    protected $table = 'eventos_chamado';

    const UPDATED_AT = null;

    protected $fillable = ['chamado_id', 'usuario_id', 'acao', 'de', 'para', 'dados'];

    protected $casts = [
        'acao' => AcaoEvento::class,
        'dados' => 'array',
    ];

    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
