{{-- Cartão "Meu resumo" do portal (só aparece depois do primeiro chamado). --}}
<div>
@if ($total > 0)
    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-grafite-800 dark:bg-grafite-900">
        <h2 class="font-display text-lg font-semibold">Meu resumo</h2>

        {{-- Números --}}
        <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
            @foreach ([['Em andamento', $emAndamento], ['Concluídos', $resolvidos], ['No total', $total]] as [$rotulo, $valor])
                <div class="rounded-xl bg-slate-50 px-2 py-2.5 dark:bg-grafite-850">
                    <dd class="font-display text-2xl font-bold tabular-nums">{{ $valor }}</dd>
                    <dt class="text-xs text-slate-500 dark:text-zinc-400">{{ $rotulo }}</dt>
                </div>
            @endforeach
        </dl>

        {{-- Chamados por mês (últimos 6 meses) --}}
        <h3 class="mt-5 text-sm font-semibold">Chamados por mês</h3>
        <div class="mt-2 flex h-28 items-end gap-2" role="img"
            aria-label="Chamados por mês: {{ $porMes->map(fn ($m) => $m['nome'].' '.$m['total'])->implode(', ') }}">
            @foreach ($porMes as $m)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $m['nome'] }}: {{ $m['total'] }} {{ $m['total'] === 1 ? 'chamado' : 'chamados' }}">
                    <span class="text-xs font-semibold tabular-nums {{ $m['total'] ? '' : 'text-slate-400 dark:text-zinc-500' }}">{{ $m['total'] }}</span>
                    <span class="block w-full rounded-t-md {{ $m['total'] ? '' : 'bg-slate-100 dark:bg-grafite-800' }}"
                        style="height: {{ $m['total'] ? max(6, round($m['total'] * 100 / $maxMes) * 0.7) : 3 }}px; @if ($m['total']) background: var(--serie-1) @endif"></span>
                    <span class="text-xs text-slate-500 dark:text-zinc-400">{{ $m['rotulo'] }}</span>
                </div>
            @endforeach
        </div>

        {{-- Assuntos mais usados --}}
        <h3 class="mt-5 text-sm font-semibold">Assuntos que mais abri</h3>
        <div class="mt-3">
            @include('partials.rosca', [
                'titulo' => 'Assuntos que mais abri',
                'centro' => $total === 1 ? 'chamado' : 'chamados',
                'fatias' => $assuntos,
            ])
        </div>
    </section>
@endif
</div>
