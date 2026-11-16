<?php

namespace App\Enums;

/** Tipos de campo personalizado do formulário. */
enum TipoCampo: string
{
    case Texto = 'texto';
    case TextoLongo = 'texto_longo';
    case Numero = 'numero';
    case Lista = 'lista';
    case Data = 'data';
    case SimNao = 'sim_nao';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Texto => 'Texto curto',
            self::TextoLongo => 'Texto longo',
            self::Numero => 'Número',
            self::Lista => 'Lista de opções',
            self::Data => 'Data',
            self::SimNao => 'Sim ou não',
        };
    }
}
