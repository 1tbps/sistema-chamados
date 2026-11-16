<?php

namespace App\Enums;

/** Resposta (o funcionário vê) ou nota interna (só a TI vê). */
enum TipoMensagem: string
{
    case Resposta = 'resposta';
    case NotaInterna = 'nota_interna';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Resposta => 'Resposta',
            self::NotaInterna => 'Nota interna',
        };
    }
}
