<?php

namespace App\Livewire\Portal;

use App\Enums\StatusChamado;
use App\Models\Chamado;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/** Quadro "Meus chamados" ao lado do formulário: os três mais recentes. */
class MeusChamadosRecentes extends Component
{
    #[On('chamado-aberto')]
    public function atualizar(): void
    {
        // Só re-renderiza.
    }

    public function render()
    {
        $chamados = Chamado::where('solicitante_id', Auth::id())
            ->latest('updated_at')->limit(3)->get();

        return view('livewire.portal.meus-chamados-recentes', compact('chamados'));
    }

    /** Linha de apoio do cartão ("Atualizado há 20 min", "Fechado em 05/11"). */
    public static function legenda(Chamado $chamado): string
    {
        return match ($chamado->status) {
            StatusChamado::Resolvido => 'Resolvido em '.($chamado->resolvido_em ?? $chamado->updated_at)->format('d/m'),
            StatusChamado::Fechado => 'Fechado em '.($chamado->fechado_em ?? $chamado->updated_at)->format('d/m'),
            StatusChamado::AguardandoFuncionario => 'A TI respondeu '.\App\Support\Datas::relativa($chamado->updated_at),
            default => 'Atualizado '.\App\Support\Datas::relativa($chamado->updated_at),
        };
    }
}
