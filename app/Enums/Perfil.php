<?php

namespace App\Enums;

/** Perfil de acesso da pessoa. */
enum Perfil: string
{
    case Funcionario = 'funcionario';
    case Tecnico = 'tecnico';
    case Coordenador = 'coordenador';
    case Administrador = 'administrador';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Funcionario => 'Funcionário',
            self::Tecnico => 'Técnico',
            self::Coordenador => 'Coordenador',
            self::Administrador => 'Administrador',
        };
    }

    /** Técnico, coordenador e administrador trabalham no painel da TI. */
    public function ehEquipeTi(): bool
    {
        return $this !== self::Funcionario;
    }
}
