<?php

namespace App\Enums;

/** Origem da conta: Google corporativo, Gmail pessoal ou local (usuário e senha, inclui a de emergência). */
enum TipoConta: string
{
    case Corporativa = 'corporativa';
    case Pessoal = 'pessoal';
    case Local = 'local';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Corporativa => 'Corporativa',
            self::Pessoal => 'Pessoal',
            self::Local => 'Usuário e senha',
        };
    }
}
