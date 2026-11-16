<?php

namespace App\Enums;

/** Resposta à pergunta "Isso impede o seu trabalho?" do portal. */
enum ImpedeTrabalho: string
{
    case Nao = 'nao';
    case EmParte = 'em_parte';
    case Sim = 'sim';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Nao => 'Não',
            self::EmParte => 'Em parte',
            self::Sim => 'Sim, estou parado',
        };
    }

    /** Prioridade sugerida a partir da resposta; o técnico pode alterar. */
    public function prioridadeSugerida(): Prioridade
    {
        return match ($this) {
            self::Sim => Prioridade::Urgente,
            self::EmParte => Prioridade::Alta,
            self::Nao => Prioridade::Normal,
        };
    }
}
