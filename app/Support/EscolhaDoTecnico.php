<?php

namespace App\Support;

use App\Models\Configuracao;
use Throwable;

/**
 * Funcionário escolhe o técnico ao abrir o chamado (docs/escolha-do-tecnico.md).
 * O administrador liga e desliga em Configurações › Pessoas e acesso. Padrão: ligado.
 */
class EscolhaDoTecnico
{
    public const CHAVE = 'portal.escolher_tecnico';

    public static function ligada(): bool
    {
        try {
            return (bool) Configuracao::valor(self::CHAVE, true);
        } catch (Throwable) {
            return false;
        }
    }

    public static function definir(bool $ligada): void
    {
        Configuracao::definir(self::CHAVE, $ligada);
    }
}
