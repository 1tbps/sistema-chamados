<?php

namespace App\Models;

use App\Enums\TipoCampo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Campo extra do formulário. Sem tipo de chamado, vale para todos. */
class CampoPersonalizado extends Model
{
    protected $table = 'campos_personalizados';

    protected $fillable = [
        'tipo_chamado_id', 'rotulo', 'chave', 'tipo', 'opcoes', 'ajuda', 'obrigatorio', 'ordem', 'ativo',
    ];

    protected $casts = [
        'tipo' => TipoCampo::class,
        'opcoes' => 'array',
        'obrigatorio' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function tipoChamado(): BelongsTo
    {
        return $this->belongsTo(TipoChamado::class);
    }
}
