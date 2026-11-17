@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    // Prioridade é uma escala ordenada: um só tom, mais escuro quanto mais urgente.
    $tomPrioridade = [
        'urgente' => 'bg-orange-800 text-white dark:bg-orange-500 dark:text-grafite-950',
        'alta' => 'bg-orange-600 text-white dark:bg-orange-400 dark:text-grafite-950',
        'normal' => 'bg-orange-300 text-orange-950 dark:bg-orange-300/70 dark:text-grafite-950',
        'baixa' => 'bg-orange-100 text-orange-900 dark:bg-orange-200/40 dark:text-zinc-100',
    ];
    $totalPrioridade = max(1, $porPrioridade->sum('total'));
    $maxSetor = max(1, (int) $porSetor->max('total'));
@endphp
<div class="space-y-6" wire:poll.60s.visible>
    {{-- Alerta de prazos --}}
    @if ($kpis['estourados'] > 0)
        <div role="alert" class="flex flex-wrap items-center gap-4 rounded-2xl border border-orange-200 bg-orange-50 px-5 py-4 dark:border-orange-900/60 dark:bg-orange-950/30">
            <span class="flex size-10 items-center justify-center rounded-xl bg-orange-500 text-white" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/></svg>
            </span>
            <p class="flex-1 text-orange-950 dark:text-orange-100">
                <strong>{{ $kpis['estourados'] }} {{ $kpis['estourados'] === 1 ? 'chamado estourou' : 'chamados estouraram' }} o prazo</strong>{{ $kpis['vencendo'] ? ' e '.$kpis['vencendo'].' '.($kpis['vencendo'] === 1 ? 'vence' : 'vencem').' na próxima hora' : '' }}.
            </p>
            <a href="{{ route('painel.fila', ['aba' => 'estourados']) }}" class="font-semibold text-orange-900 underline dark:text-orange-200">Ver chamados</a>
        </div>
    @endif

    {{-- Números do dia --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Abertos', $kpis['abertos'], $kpis['novosHoje'].($kpis['novosHoje'] === 1 ? ' novo hoje' : ' novos hoje'), route('painel.fila'), ''],
            ['Em atendimento', $kpis['emAtendimento'], $kpis['tecnicosAtendendo'].($kpis['tecnicosAtendendo'] === 1 ? ' técnico atendendo agora' : ' técnicos atendendo agora'), route('painel.fila'), ''],
            ['Prazo estourado', $kpis['estourados'], $kpis['vencendo'].' '.($kpis['vencendo'] === 1 ? 'vence' : 'vencem').' em menos de 1h', route('painel.fila', ['aba' => 'estourados']), $kpis['estourados'] ? 'text-orange-700 dark:text-orange-400' : ''],
            ['Resolvidos hoje', $kpis['resolvidosHoje'], $kpis['tempoMedio'] ? 'Tempo médio: '.$kpis['tempoMedio'] : 'Nenhum ainda hoje', null, ''],
        ] as [$rotulo, $valor, $apoio, $link, $cor])
            @php($tag = $link ? 'a' : 'div')
            <{{ $tag }} @if ($link) href="{{ $link }}" @endif class="{{ $cartao }} block p-5 {{ $link ? 'hover:border-slate-300 dark:hover:border-zinc-700' : '' }}">
                <p class="text-sm text-slate-600 dark:text-zinc-400">{{ $rotulo }}</p>
                <p class="mt-1 font-display text-4xl font-bold tabular-nums {{ $cor }}">{{ $valor }}</p>
                <p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">{{ $apoio }}</p>
            </{{ $tag }}>
        @endforeach
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[1.6fr_1fr]">
        {{-- Por setor: barras ordenadas, um só tom --}}
        <section class="{{ $cartao }} p-6">
            <div class="flex items-baseline justify-between gap-2">
                <h2 class="font-display text-lg font-semibold">Chamados por setor</h2>
                <span class="text-sm text-slate-500 dark:text-zinc-400">últimos 30 dias</span>
            </div>
            @if ($porSetor->isEmpty())
                <p class="mt-4 text-sm text-slate-500 dark:text-zinc-400">Nenhum chamado nos últimos 30 dias.</p>
            @else
                <ul class="mt-4 space-y-2.5">
                    @foreach ($porSetor as $linha)
                        <li class="grid grid-cols-[5.5rem_1fr_2.5rem] items-center gap-3 text-sm" title="{{ $linha->nome }}: {{ $linha->total }} {{ $linha->total == 1 ? 'chamado' : 'chamados' }}">
                            <span class="truncate">{{ $linha->rotulo }}</span>
                            <span class="h-3 overflow-hidden rounded-full bg-slate-100 dark:bg-grafite-800">
                                <span class="block h-full rounded-full bg-blue-700 dark:bg-blue-400" style="width: {{ round($linha->total * 100 / $maxSetor) }}%"></span>
                            </span>
                            <span class="text-right font-semibold tabular-nums">{{ $linha->total }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Fila por prioridade: barra segmentada + legenda com números --}}
        <section class="{{ $cartao }} p-6">
            <div class="flex items-baseline justify-between gap-2">
                <h2 class="font-display text-lg font-semibold">Fila por prioridade</h2>
                <span class="text-sm text-slate-500 dark:text-zinc-400">{{ $kpis['abertos'] }} na fila</span>
            </div>
            @if ($kpis['abertos'] === 0)
                <p class="mt-4 text-sm text-slate-500 dark:text-zinc-400">Fila vazia.</p>
            @else
                <div class="mt-4 flex h-10 gap-0.5 overflow-hidden rounded-lg" role="img" aria-label="Fila por prioridade: {{ $porPrioridade->map(fn ($l) => $l['prioridade']->rotulo().' '.$l['total'])->implode(', ') }}">
                    @foreach ($porPrioridade as $linha)
                        @continue($linha['total'] === 0)
                        @php($pct = $linha['total'] * 100 / $totalPrioridade)
                        <span class="flex items-center justify-center text-sm font-semibold {{ $tomPrioridade[$linha['prioridade']->value] }}" style="width: {{ $pct }}%" title="{{ $linha['prioridade']->rotulo() }}: {{ $linha['total'] }}">
                            {{ $pct >= 12 ? $linha['total'] : '' }}
                        </span>
                    @endforeach
                </div>
                <ul class="mt-4 grid grid-cols-2 gap-2 text-sm">
                    @foreach ($porPrioridade as $linha)
                        <li class="flex items-center gap-2">
                            <span class="size-3 rounded-sm {{ Str::before($tomPrioridade[$linha['prioridade']->value], ' text-') }}" aria-hidden="true"></span>
                            <span class="flex-1">{{ $linha['prioridade']->rotulo() }}</span>
                            <span class="font-semibold tabular-nums">{{ $linha['total'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Problemas mais comuns --}}
    <section class="{{ $cartao }} p-6">
        <div class="flex items-baseline justify-between gap-2">
            <h2 class="font-display text-lg font-semibold">Problemas mais comuns</h2>
            <span class="text-sm text-slate-500 dark:text-zinc-400">últimos 30 dias</span>
        </div>
        @if ($porTipo->isEmpty())
            <p class="mt-4 text-sm text-slate-500 dark:text-zinc-400">Nenhum chamado nos últimos 30 dias.</p>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($porTipo as $linha)
                    @php($pct = (int) round($linha->total * 100 / $totalTipos))
                    <li title="{{ $linha->rotulo }}: {{ $linha->total }} de {{ $totalTipos }}">
                        <div class="flex justify-between text-sm"><span>{{ $linha->rotulo }}</span><span class="font-semibold tabular-nums">{{ $pct }}%</span></div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-grafite-800">
                            <div class="h-full rounded-full bg-blue-700 dark:bg-blue-400" style="width: {{ $pct }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($resolvidosPelaBase > 0)
            <p class="mt-5 rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-900 dark:bg-blue-950/30 dark:text-blue-200">
                A base de conhecimento já resolveu <strong>{{ $resolvidosPelaBase }} {{ $resolvidosPelaBase === 1 ? 'problema' : 'problemas' }}</strong> sem abrir chamado.
            </p>
        @endif
    </section>

    {{-- Mais urgentes --}}
    <section class="{{ $cartao }}">
        <div class="flex items-center justify-between gap-2 px-6 pt-5">
            <h2 class="font-display text-lg font-semibold">Fila: mais urgentes</h2>
            <a href="{{ route('painel.fila') }}" class="text-sm text-blue-700 underline dark:text-blue-400">Ver fila completa</a>
        </div>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full min-w-[46rem] text-left text-[15px]">
                <thead class="text-sm text-slate-500 dark:text-zinc-400">
                    <tr class="border-b border-slate-200 dark:border-grafite-800">
                        <th class="px-6 py-2 font-medium">Nº</th><th class="px-3 py-2 font-medium">Assunto</th><th class="px-3 py-2 font-medium">Solicitante</th>
                        <th class="px-3 py-2 font-medium">Prioridade</th><th class="px-3 py-2 font-medium">Atendente</th><th class="px-6 py-2 font-medium">Prazo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-grafite-800">
                    @forelse ($urgentes as $c)
                        @php([$prazoTexto, $prazoClasse] = \App\Livewire\Painel\Fila::prazo($c))
                        <tr class="hover:bg-slate-50 dark:hover:bg-grafite-850">
                            <td class="px-6 py-3 whitespace-nowrap text-slate-600 dark:text-zinc-400"><a href="{{ route('painel.chamado', $c) }}" class="hover:underline">#{{ $c->numero }}</a></td>
                            <td class="px-3 py-3 font-semibold"><a href="{{ route('painel.chamado', $c) }}" class="hover:underline">{{ $c->assunto }}</a></td>
                            <td class="px-3 py-3">{{ $c->solicitante?->nome }}{{ $c->setor ? ' · '.$c->setor->sigla : '' }}</td>
                            <td class="px-3 py-3">@include('partials.selo-prioridade', ['prioridade' => $c->prioridade])</td>
                            <td class="px-3 py-3">
                                @if ($c->atendente)
                                    {{ $c->atendente_id === auth()->id() ? 'Você' : $c->atendente->nome }}
                                @else
                                    <a href="{{ route('painel.chamado', $c) }}" class="rounded-lg border border-dashed border-orange-400 bg-orange-50 px-2.5 py-1 text-sm font-semibold whitespace-nowrap text-orange-800 dark:border-orange-700 dark:bg-orange-950/30 dark:text-orange-300">Sem atendente</a>
                                @endif
                            </td>
                            <td class="px-6 py-3 whitespace-nowrap {{ $prazoClasse }}">{{ $prazoTexto }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-zinc-400">Nenhum chamado em aberto.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
