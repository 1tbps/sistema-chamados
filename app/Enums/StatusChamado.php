<?php

namespace App\Enums;

/** Ciclo de vida do chamado. */
enum StatusChamado: string
{
    case Aberto = 'aberto';
    case EmAtendimento = 'em_atendimento';
    case AguardandoFuncionario = 'aguardando_funcionario';
    case Resolvido = 'resolvido';
    case Fechado = 'fechado';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Aberto',
            self::EmAtendimento => 'Em atendimento',
            self::AguardandoFuncionario => 'Aguardando funcionário',
            self::Resolvido => 'Resolvido',
            self::Fechado => 'Fechado',
        };
    }

    /** Status em que o chamado ainda está na fila da TI. */
    public function emAberto(): bool
    {
        return in_array($this, [self::Aberto, self::EmAtendimento, self::AguardandoFuncionario], true);
    }

    /** O cronômetro do SLA fica parado enquanto a TI espera o funcionário ou a confirmação da solução. */
    public function pausaSla(): bool
    {
        return in_array($this, [self::AguardandoFuncionario, self::Resolvido], true);
    }
}
