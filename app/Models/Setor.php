<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Setor extends Model
{
    protected $table = 'setores';

    protected $fillable = ['codigo', 'nome', 'sigla', 'andar', 'ativo'];

    protected $casts = ['ativo' => 'boolean'];

    public function pessoas(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class);
    }
}
