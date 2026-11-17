<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Anexo extends Model
{
    protected $table = 'anexos';

    const UPDATED_AT = null;

    protected $fillable = [
        'chamado_id', 'mensagem_id', 'enviado_por_id', 'nome_original', 'caminho', 'tipo_mime', 'tamanho',
    ];

    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    public function mensagem(): BelongsTo
    {
        return $this->belongsTo(Mensagem::class);
    }

    public function enviadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enviado_por_id');
    }

    public function ehImagem(): bool
    {
        return str_starts_with((string) $this->tipo_mime, 'image/');
    }

    /** Quem pode abrir: a TI sempre; o funcionário só os do próprio chamado e fora de nota interna. */
    public function podeSerVistoPor(User $user): bool
    {
        if ($user->ehEquipeTi()) {
            return true;
        }
        $this->loadMissing(['chamado', 'mensagem']);

        return $this->chamado?->solicitante_id === $user->id
            && ($this->mensagem === null || $this->mensagem->tipo === \App\Enums\TipoMensagem::Resposta);
    }
}
