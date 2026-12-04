<?php

namespace App\Livewire\Portal;

use App\Enums\StatusChamado;
use App\Models\Chamado;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Cartão "Meu resumo" no portal: números dos chamados da pessoa, chamados por
 * mês (últimos 6) e os assuntos (tipos de chamado) que ela mais usou.
 */
class MeuResumo extends Component
{
    #[On('chamado-aberto')]
    public function atualizar(): void
    {
        // Só re-renderiza.
    }

    public function render()
    {
        // Chamados mesclados em outro não contam: o problema é o mesmo do principal.
        $meus = fn () => Chamado::where('solicitante_id', Auth::id())->whereNull('mesclado_em_id');

        $total = $meus()->count();
        $emAndamento = $meus()->whereIn('status', collect(StatusChamado::cases())->filter->emAberto()->map->value->all())->count();

        // Por mês, agrupado em PHP para funcionar igual no MariaDB e no SQLite dos testes.
        $inicio = now()->startOfMonth()->subMonths(5);
        $datas = $meus()->where('created_at', '>=', $inicio)->pluck('created_at');
        $porMes = collect(range(0, 5))->map(function ($i) use ($inicio, $datas) {
            $mes = $inicio->copy()->addMonths($i);

            return [
                'rotulo' => ucfirst(rtrim($mes->translatedFormat('M'), '.')),
                'nome' => ucfirst($mes->translatedFormat('F \d\e Y')),
                'total' => $datas->filter(fn ($d) => $d->isSameMonth($mes))->count(),
            ];
        });

        // Assuntos mais usados: os 4 principais e o resto em "Outros".
        $porTipo = $meus()
            ->join('tipos_chamado', 'tipos_chamado.id', '=', 'chamados.tipo_chamado_id')
            ->selectRaw('tipos_chamado.nome as rotulo, count(*) as total')
            ->groupBy('tipos_chamado.nome')->orderByDesc('total')->orderBy('tipos_chamado.nome')->get();
        $principais = $porTipo->take(4);
        $outros = (int) $porTipo->skip(4)->sum('total');

        return view('livewire.portal.meu-resumo', [
            'total' => $total,
            'emAndamento' => $emAndamento,
            'resolvidos' => $total - $emAndamento,
            'porMes' => $porMes,
            'maxMes' => max(1, $porMes->max('total')),
            'assuntos' => $principais->values()->map(fn ($l, $i) => ['rotulo' => $l->rotulo, 'total' => (int) $l->total, 'cor' => 'var(--serie-'.($i + 1).')'])
                ->when($outros > 0, fn ($c) => $c->push(['rotulo' => 'Outros', 'total' => $outros, 'cor' => 'var(--serie-outros)']))->all(),
        ]);
    }
}
