<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RespostaPronta extends Model
{
    protected $table = 'respostas_prontas';

    protected $fillable = ['titulo', 'corpo', 'tipo_chamado_id', 'criado_por_id', 'ordem', 'ativo'];

    protected $casts = ['ativo' => 'boolean'];

    /** Marcadores que podem ser usados no texto. */
    public const MARCADORES = [
        '{nome}' => 'primeiro nome de quem abriu',
        '{numero}' => 'número do chamado',
        '{tecnico}' => 'seu primeiro nome',
        '{setor}' => 'sigla do setor',
    ];

    /** Texto pronto para o chamado, com os marcadores trocados. */
    public function aplicar(Chamado $chamado, User $tecnico): string
    {
        $primeiro = fn (?string $nome) => \Illuminate\Support\Str::before(trim((string) $nome), ' ');

        return strtr($this->corpo, [
            '{nome}' => $primeiro($chamado->solicitante?->nome),
            '{numero}' => $chamado->numero,
            '{tecnico}' => $primeiro($tecnico->nome),
            '{setor}' => (string) $chamado->setor?->sigla,
        ]);
    }

    public function tipoChamado(): BelongsTo
    {
        return $this->belongsTo(TipoChamado::class);
    }

    public function criadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por_id');
    }
}
