<?php

namespace App\Livewire\Painel;

use App\Enums\Prioridade;
use App\Enums\StatusChamado;
use App\Models\Artigo;
use App\Models\Chamado;
use App\Support\Sla;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Painel da TI: números do dia, prazos, setores e problemas mais comuns e os
 * chamados mais urgentes. Ver design/telas (02-painel-ti.png).
 */
class Dashboard extends Component
{
    public function mount(): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);
    }

    public function render()
    {
        $abertos = Fila::statusEmAberto();
        $naFila = Chamado::whereIn('status', $abertos);
        $agora = now();

        $estourados = (clone $naFila)->whereIn('status', [StatusChamado::Aberto, StatusChamado::EmAtendimento])
            ->whereNotNull('solucao_ate')->where('solucao_ate', '<', $agora)->count();
        $vencendo = (clone $naFila)->whereIn('status', [StatusChamado::Aberto, StatusChamado::EmAtendimento])
            ->whereBetween('solucao_ate', [$agora, $agora->copy()->addHour()])->count();

        $resolvidosHoje = Chamado::whereNotNull('resolvido_em')->where('resolvido_em', '>=', today())->get(['created_at', 'resolvido_em', 'sla_pausa_min']);
        $mediaMin = $resolvidosHoje->isEmpty() ? null : (int) round($resolvidosHoje->avg(
            fn ($c) => max(0, Sla::minutosEntre($c->created_at, $c->resolvido_em) - (int) $c->sla_pausa_min)
        ));

        $desde = now()->subDays(30);
        $porSetor = Chamado::where('chamados.created_at', '>=', $desde)
            ->join('setores', 'setores.id', '=', 'chamados.setor_id')
            ->selectRaw('setores.sigla as rotulo, setores.nome as nome, count(*) as total')
            ->groupBy('setores.sigla', 'setores.nome')->orderByDesc('total')->limit(6)->get();

        $porTipo = Chamado::where('chamados.created_at', '>=', $desde)
            ->join('tipos_chamado', 'tipos_chamado.id', '=', 'chamados.tipo_chamado_id')
            ->selectRaw('tipos_chamado.nome as rotulo, count(*) as total')
            ->groupBy('tipos_chamado.nome')->orderByDesc('total')->limit(5)->get();
        $totalTipos = (int) Chamado::where('created_at', '>=', $desde)->count();

        $porPrioridade = collect([Prioridade::Urgente, Prioridade::Alta, Prioridade::Normal, Prioridade::Baixa])
            ->map(fn ($p) => ['prioridade' => $p, 'total' => (clone $naFila)->where('prioridade', $p)->count()]);

        return view('livewire.painel.dashboard', [
            'kpis' => [
                'abertos' => (clone $naFila)->count(),
                'novosHoje' => Chamado::where('created_at', '>=', today())->count(),
                'emAtendimento' => Chamado::where('status', StatusChamado::EmAtendimento)->count(),
                'tecnicosAtendendo' => Chamado::where('status', StatusChamado::EmAtendimento)->whereNotNull('atendente_id')->distinct()->count('atendente_id'),
                'estourados' => $estourados,
                'vencendo' => $vencendo,
                'resolvidosHoje' => $resolvidosHoje->count(),
                'tempoMedio' => $mediaMin !== null ? Sla::descrever($mediaMin) : null,
            ],
            'porSetor' => $porSetor,
            'porTipo' => $porTipo,
            'totalTipos' => $totalTipos,
            'outrosTipos' => max(0, $totalTipos - (int) $porTipo->sum('total')),
            'porPrioridade' => $porPrioridade,
            'resolvidosPelaBase' => (int) Artigo::sum('resolveu_sem_chamado'),
            'urgentes' => (clone $naFila)->with(['solicitante', 'setor', 'atendente'])
                ->orderByRaw('CASE WHEN solucao_ate IS NULL THEN 1 ELSE 0 END')->orderBy('solucao_ate')->limit(5)->get(),
        ]);
    }
}
