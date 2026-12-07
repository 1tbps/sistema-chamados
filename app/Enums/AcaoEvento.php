<?php

namespace App\Enums;

/** Ações registradas no histórico do chamado. */
enum AcaoEvento: string
{
    case Aberto = 'aberto';
    case Assumido = 'assumido';
    case Transferido = 'transferido';
    case PrioridadeAlterada = 'prioridade_alterada';
    case StatusAlterado = 'status_alterado';
    case TipoAlterado = 'tipo_alterado';
    case Mesclado = 'mesclado';
    case Reaberto = 'reaberto';
    case SlaEstourado = 'sla_estourado';
    case Escolhido = 'escolhido';
    case VoltouParaFila = 'voltou_para_fila';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Chamado aberto',
            self::Assumido => 'Chamado assumido',
            self::Transferido => 'Chamado transferido',
            self::PrioridadeAlterada => 'Prioridade alterada',
            self::StatusAlterado => 'Status alterado',
            self::TipoAlterado => 'Tipo alterado',
            self::Mesclado => 'Chamado mesclado',
            self::Reaberto => 'Chamado reaberto',
            self::SlaEstourado => 'Prazo estourado',
            self::Escolhido => 'Técnico escolhido por quem abriu',
            self::VoltouParaFila => 'Voltou para a fila geral',
        };
    }
}
