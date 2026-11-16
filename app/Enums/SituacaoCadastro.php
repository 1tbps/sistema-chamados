<?php

namespace App\Enums;

/** Situação do cadastro: Gmail pessoal começa pendente até a TI aprovar. */
enum SituacaoCadastro: string
{
    case Pendente = 'pendente';
    case Ativo = 'ativo';
    case Recusado = 'recusado';
    case Desativado = 'desativado';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Ativo => 'Ativo',
            self::Recusado => 'Recusado',
            self::Desativado => 'Desativado',
        };
    }
}
