@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900 print:break-inside-avoid print:border-slate-300';
    $maxPeriodo = max(1, max(array_column($periodo, 'total') ?: [0]));
    $maxSetor = max(1, (int) $setores->max('total'));
    $T = fn ($m) => \App\Support\Relatorio::tempo($m);
@endphp
<div class="space-y-6">
    {{-- Período e exportação --}}
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex gap-1 rounded-xl bg-slate-200/60 p-1 dark:bg-grafite-900" role="tablist" aria-label="Período">
            @foreach (\App\Support\Relatorio::PERIODOS as $p)
                <button type="button" role="tab" wire:click="$set('dias', {{ $p }})" aria-selected="{{ $dias === $p ? 'true' : 'false' }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold {{ $dias === $p ? 'bg-white shadow-sm dark:bg-grafite-800' : 'text-slate-700 dark:text-zinc-300' }}">{{ $p }} dias</button>
            @endforeach
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:hover:bg-grafite-800">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg> Exportar PDF
            </button>
            <a href="{{ route('painel.relatorios.planilha', ['dias' => $dias]) }}" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:hover:bg-grafite-800">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg> Exportar planilha
            </a>
        </div>
    </div>
    <p class="hidden text-sm text-slate-600 print:block">Período: {{ $r->inicio->format('d/m/Y') }} a {{ $r->fim->format('d/m/Y') }} · gerado em {{ now()->format('d/m/Y H:i') }}</p>

    {{-- Resumo --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5 print:grid-cols-5">
        @foreach ([
            ['Chamados abertos', $resumo['abertos'], 'no período'],
            ['Resolvidos', $resumo['resolvidos'], 'no período'],
            ['1ª resposta (média)', $T($resumo['primeiraResposta']), 'do chamado aberto até a primeira resposta'],
            ['Tempo de solução (média)', $T($resumo['solucao']), 'em horário de atendimento, sem as pausas'],
            ['Dentro do prazo', $resumo['noPrazo'] === null ? '—' : $resumo['noPrazo'].'%', 'dos chamados resolvidos'],
        ] as [$rotulo, $valor, $apoio])
            <div class="{{ $cartao }} p-5">
                <p class="text-sm text-slate-600 dark:text-zinc-400">{{ $rotulo }}</p>
                <p class="mt-1 font-display text-3xl font-bold tabular-nums">{{ $valor }}</p>
                <p class="mt-2 text-xs text-slate-500 dark:text-zinc-400">{{ $apoio }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2 print:grid-cols-2">
        {{-- Abertos por dia/semana: colunas de um só tom, valor em cima --}}
        <section class="{{ $cartao }} p-6">
            <h2 class="font-display text-lg font-semibold">Chamados abertos por {{ $dias <= 7 ? 'dia' : 'semana' }}</h2>
            <div class="mt-6 flex h-52 items-end gap-2" role="img" aria-label="Chamados abertos por {{ $dias <= 7 ? 'dia' : 'semana' }}: {{ collect($periodo)->map(fn ($p) => $p['titulo'].' '.$p['total'])->implode(', ') }}">
                @foreach ($periodo as $p)
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1" title="{{ $p['titulo'] }}: {{ $p['total'] }} {{ $p['total'] === 1 ? 'chamado' : 'chamados' }}">
                        <span class="text-xs font-semibold tabular-nums">{{ $p['total'] }}</span>
                        <span class="w-full max-w-16 rounded-t-md bg-blue-700 dark:bg-blue-400" style="height: {{ max(2, round($p['total'] * 100 / $maxPeriodo)) }}%"></span>
                    </div>
                @endforeach
            </div>
            <div class="mt-1 flex gap-2 border-t border-slate-200 pt-1 dark:border-grafite-800">
                @foreach ($periodo as $p)
                    <span class="min-w-0 flex-1 truncate text-center text-[11px] text-slate-500 dark:text-zinc-400">{{ $p['rotulo'] }}</span>
                @endforeach
            </div>
            @if ($dias > 7)<p class="mt-2 text-xs text-slate-500 dark:text-zinc-400">Cada coluna é uma semana, a partir da data indicada.</p>@endif
        </section>

        {{-- Por setor --}}
        <section class="{{ $cartao }} p-6">
            <h2 class="font-display text-lg font-semibold">Chamados por setor</h2>
            <div class="viz">
            @forelse ($setores as $s)
                <div class="mt-3 grid grid-cols-[5.5rem_1fr_2.5rem] items-center gap-3 text-sm" title="{{ $s['nome'] }}: {{ $s['total'] }}">
                    <span class="truncate">{{ $s['rotulo'] }}</span>
                    <span class="h-3 overflow-hidden rounded-full bg-slate-100 dark:bg-grafite-800"><span class="block h-full rounded-full" style="width: {{ round($s['total'] * 100 / $maxSetor) }}%; background: var(--serie-{{ $loop->iteration }})"></span></span>
                    <span class="text-right font-semibold tabular-nums">{{ $s['total'] }}</span>
                </div>
            @empty
                <p class="mt-3 text-sm text-slate-500 dark:text-zinc-400">Nenhum chamado no período.</p>
            @endforelse
            </div>
        </section>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[1.5fr_1fr] print:grid-cols-1">
        {{-- Por técnico --}}
        <section class="{{ $cartao }} p-6">
            <h2 class="font-display text-lg font-semibold">Desempenho por técnico</h2>
            <p class="text-sm text-slate-500 dark:text-zinc-400">Chamados resolvidos no período.</p>
            <div class="mt-3 overflow-x-auto print:overflow-visible">
                <table class="w-full min-w-[40rem] text-left text-[15px] print:min-w-0">
                    <thead class="text-sm text-slate-500 dark:text-zinc-400"><tr class="border-b border-slate-200 dark:border-grafite-800">
                        <th class="py-2 font-medium">Técnico</th><th class="py-2 font-medium">Resolvidos</th><th class="py-2 font-medium">Escolhido por quem abriu</th><th class="py-2 font-medium">1ª resposta</th><th class="py-2 font-medium">Tempo de solução</th><th class="py-2 font-medium">Dentro do prazo</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-grafite-800">
                        @forelse ($tecnicos as $t)
                            <tr>
                                <td class="py-2.5 font-semibold">{{ $t['nome'] }}</td>
                                <td class="py-2.5 tabular-nums">{{ $t['resolvidos'] }}</td>
                                <td class="py-2.5 tabular-nums">{{ $t['escolhidos'] }}</td>
                                <td class="py-2.5">{{ $T($t['primeiraResposta']) }}</td>
                                <td class="py-2.5">{{ $T($t['solucao']) }}</td>
                                <td class="py-2.5">{{ $t['noPrazo'] === null ? '—' : $t['noPrazo'].'%' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500 dark:text-zinc-400">Nenhum chamado resolvido no período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Base de conhecimento --}}
        <section class="{{ $cartao }} p-6">
            <h2 class="font-display text-lg font-semibold">Base de conhecimento</h2>
            <p class="mt-2 font-display text-4xl font-bold tabular-nums">{{ $base['total'] }}</p>
            <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">problemas resolvidos pelo próprio funcionário, sem abrir chamado (desde o início).</p>
            @if ($base['maisUtil'])
                <p class="mt-4 rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-900 dark:bg-blue-950/30 dark:text-blue-200">Artigo mais útil: <strong>{{ $base['maisUtil']->titulo }}</strong> ({{ $base['maisUtil']->resolveu_sem_chamado }})</p>
            @endif
        </section>
    </div>
</div>
