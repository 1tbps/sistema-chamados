<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoChamado extends Model
{
    protected $table = 'tipos_chamado';

    protected $fillable = ['nome', 'descricao', 'icone', 'ordem', 'ativo'];

    protected $casts = ['ativo' => 'boolean'];

    public function campos(): HasMany
    {
        return $this->hasMany(CampoPersonalizado::class)->orderBy('ordem');
    }

    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }
}
