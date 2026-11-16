<?php

namespace App\Enums;

/** Etapa de publicação do artigo. */
enum SituacaoArtigo: string
{
    case Rascunho = 'rascunho';
    case AguardandoAprovacao = 'aguardando_aprovacao';
    case Publicado = 'publicado';
    case Arquivado = 'arquivado';

    /** Texto mostrado nas telas. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::AguardandoAprovacao => 'Aguardando aprovação',
            self::Publicado => 'Publicado',
            self::Arquivado => 'Arquivado',
        };
    }
}
