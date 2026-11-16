<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RespostaPronta extends Model
{
    protected $table = 'respostas_prontas';

    protected $fillable = ['titulo', 'corpo', 'tipo_chamado_id', 'criado_por_id', 'ordem', 'ativo'];

    protected $casts = ['ativo' => 'boolean'];

    public function tipoChamado(): BelongsTo
    {
        return $this->belongsTo(TipoChamado::class);
    }

    public function criadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por_id');
    }
}
