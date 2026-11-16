<?php

namespace App\Models;

use App\Enums\Prioridade;
use Illuminate\Database\Eloquent\Model;

/** Prazos de uma prioridade, em minutos de horário de atendimento. */
class PrazoSla extends Model
{
    protected $table = 'prazos_sla';

    protected $fillable = ['prioridade', 'primeira_resposta_min', 'solucao_min'];

    protected $casts = ['prioridade' => Prioridade::class];

    public static function para(Prioridade $prioridade): ?self
    {
        return static::where('prioridade', $prioridade)->first();
    }
}
