{{-- Cartão "Meu resumo" do portal, entre a saudação e o formulário (só aparece depois do primeiro chamado). --}}
<div>
@if ($total > 0)
    <section class="viz mt-8 rounded-2xl border border-slate-200 bg-white p-5 dark:border-grafite-800 dark:bg-grafite-900">
        <h2 class="font-display text-lg font-semibold">Meu resumo</h2>

        <div class="mt-3 grid gap-6 md:grid-cols-2 xl:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)_minmax(0,1.2fr)] xl:divide-x xl:divide-slate-200 xl:dark:divide-grafite-800">
            {{-- Números --}}
            <dl class="grid grid-cols-3 content-start gap-2 text-center md:col-span-2 xl:col-span-1 xl:grid-cols-1 xl:pr-6 xl:text-left">
                @foreach ([['Em andamento', $emAndamento], ['Concluídos', $resolvidos], ['No total', $total]] as [$rotulo, $valor])
                    <div class="flex flex-col-reverse rounded-xl bg-slate-50 px-3 py-2.5 xl:flex-row xl:items-center xl:justify-between xl:gap-3 dark:bg-grafite-850">
                        <dt class="text-xs text-slate-500 xl:text-sm dark:text-zinc-400">{{ $rotulo }}</dt>
                        <dd class="font-display text-2xl font-bold tabular-nums">{{ $valor }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- Chamados por mês (últimos 6 meses) --}}
            <div class="xl:px-6">
                <h3 class="text-sm font-semibold">Chamados por mês</h3>
                <div class="mt-2 flex h-36 items-end gap-2" role="img"
                    aria-label="Chamados por mês: {{ $porMes->map(fn ($m) => $m['nome'].' '.$m['total'])->implode(', ') }}">
                    @foreach ($porMes as $m)
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $m['nome'] }}: {{ $m['total'] }} {{ $m['total'] === 1 ? 'chamado' : 'chamados' }}">
                            <span class="text-xs font-semibold tabular-nums {{ $m['total'] ? '' : 'text-slate-400 dark:text-zinc-500' }}">{{ $m['total'] }}</span>
                            <span class="block w-full max-w-10 rounded-t-md {{ $m['total'] ? '' : 'bg-slate-100 dark:bg-grafite-800' }}"
                                style="height: {{ $m['total'] ? max(6, round($m['total'] * 100 / $maxMes) * 0.9) : 3 }}px; @if ($m['total']) background: var(--serie-1) @endif"></span>
                            <span class="text-xs text-slate-500 dark:text-zinc-400">{{ $m['rotulo'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Assuntos mais usados --}}
            <div class="xl:pl-6">
                <h3 class="text-sm font-semibold">Assuntos que mais abri</h3>
                <div class="mt-3">
                    @include('partials.rosca', [
                        'titulo' => 'Assuntos que mais abri',
                        'centro' => $total === 1 ? 'chamado' : 'chamados',
                        'fatias' => $assuntos,
                    ])
                </div>
            </div>
        </div>
    </section>
@endif
</div>
