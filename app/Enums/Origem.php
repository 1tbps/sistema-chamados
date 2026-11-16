<?php

namespace App\Enums;

/** Por onde o chamado ou a mensagem entrou. */
enum Origem: string
{
    case Portal = 'portal';
    case Painel = 'painel';
    case Email = 'email';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Portal => 'Portal',
            self::Painel => 'Painel da TI',
            self::Email => 'E-mail',
        };
    }
}
