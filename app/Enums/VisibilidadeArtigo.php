<?php

namespace App\Enums;

/** Quem pode ler o artigo da base de conhecimento. */
enum VisibilidadeArtigo: string
{
    case Publico = 'publico';
    case Interno = 'interno';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Publico => 'Público',
            self::Interno => 'Interno TI',
        };
    }
}
