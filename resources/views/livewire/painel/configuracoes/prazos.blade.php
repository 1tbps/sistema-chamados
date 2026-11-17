@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950';
    $erro = 'mt-1 block text-sm text-red-700 dark:text-red-400';
    $nomesDias = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
@endphp
<div class="max-w-4xl space-y-6">
    <form wire:submit="salvar" class="space-y-6">
        <section class="{{ $cartao }} p-6">
            <h2 class="font-display text-xl font-semibold">Prazos por prioridade</h2>
            <p class="text-slate-600 dark:text-zinc-400">Em minutos de horário de atendimento ({{ \App\Support\Sla::descrever(\App\Support\Sla::minutosEntreHorario()) }} = {{ \App\Support\Sla::minutosEntreHorario() }} min). Valem para chamados novos e quando a prioridade muda.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[32rem] text-left">
                    <thead class="text-sm text-slate-500 dark:text-zinc-400"><tr><th class="py-2 font-medium">Prioridade</th><th class="py-2 font-medium">Primeira resposta</th><th class="py-2 font-medium">Solução</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-grafite-800">
                        @foreach (\App\Enums\Prioridade::cases() as $p)
                            <tr wire:key="prazo-{{ $p->value }}">
                                <td class="py-3">@include('partials.selo-prioridade', ['prioridade' => $p])</td>
                                @foreach (['resposta', 'solucao'] as $qual)
                                    <td class="py-3 pr-4">
                                        <div class="flex items-center gap-2">
                                            <input type="number" min="5" step="5" wire:model.live.debounce.400ms="prazos.{{ $p->value }}.{{ $qual }}" class="{{ $campo }} max-w-28" aria-label="{{ $qual === 'resposta' ? 'Primeira resposta' : 'Solução' }} ({{ $p->rotulo() }}), em minutos">
                                            <span class="text-sm whitespace-nowrap text-slate-500 dark:text-zinc-400">min · {{ \App\Support\Sla::descrever((int) ($prazos[$p->value][$qual] ?? 0)) }}</span>
                                        </div>
                                        @error("prazos.{$p->value}.{$qual}") <span class="{{ $erro }}">{{ $message }}</span> @enderror
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="{{ $cartao }} p-6">
            <h2 class="font-display text-xl font-semibold">Horário de atendimento</h2>
            <p class="text-slate-600 dark:text-zinc-400">Fora dele (e nos feriados) o cronômetro do SLA fica parado.</p>
            <fieldset class="mt-4">
                <legend class="text-sm font-semibold">Dias</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($nomesDias as $n => $rotulo)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 has-checked:border-blue-700 has-checked:bg-blue-50 dark:border-grafite-800 dark:has-checked:bg-blue-950/40">
                            <input type="checkbox" wire:model="dias" value="{{ $n }}" class="accent-blue-700"> {{ $rotulo }}
                        </label>
                    @endforeach
                </div>
                @error('dias') <span class="{{ $erro }}">{{ $message }}</span> @enderror
            </fieldset>
            <div class="mt-4 flex flex-wrap gap-4">
                <label><span class="text-sm font-semibold">Início</span><input type="time" wire:model="inicio" class="{{ $campo }} mt-1 block"></label>
                <label><span class="text-sm font-semibold">Fim</span><input type="time" wire:model="fim" class="{{ $campo }} mt-1 block"></label>
            </div>
            @error('inicio') <span class="{{ $erro }}">{{ $message }}</span> @enderror
            @error('fim') <span class="{{ $erro }}">{{ $message }}</span> @enderror
        </section>

        <div class="flex items-center justify-end gap-3">
            @if ($salvo) <span role="status" class="text-sm text-emerald-700 dark:text-emerald-400">Prazos salvos.</span> @endif
            <button type="submit" class="rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800">Salvar prazos e horário</button>
        </div>
    </form>

    <section class="{{ $cartao }} p-6">
        <h2 class="font-display text-xl font-semibold">Feriados e pontos facultativos</h2>
        <p class="text-slate-600 dark:text-zinc-400">Dias sem atendimento, que não contam no prazo.</p>
        <form wire:submit="adicionarFeriado" class="mt-4 flex flex-wrap items-end gap-3">
            <label><span class="text-sm font-semibold">Data</span><input type="date" wire:model="feriadoData" class="{{ $campo }} mt-1 block"></label>
            <label class="flex-1"><span class="text-sm font-semibold">Descrição</span><input type="text" wire:model="feriadoDescricao" maxlength="100" placeholder="Ex.: Aniversário de São Paulo" class="{{ $campo }} mt-1"></label>
            <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Adicionar</button>
        </form>
        @error('feriadoData') <span class="{{ $erro }}">{{ $message }}</span> @enderror
        @error('feriadoDescricao') <span class="{{ $erro }}">{{ $message }}</span> @enderror
        <ul class="mt-4 divide-y divide-slate-100 dark:divide-grafite-800">
            @forelse ($feriados as $f)
                <li wire:key="feriado-{{ $f->id }}" class="flex items-center justify-between gap-3 py-2.5">
                    <span><strong class="font-semibold">{{ $f->data->format('d/m/Y') }}</strong> <span class="text-slate-500 dark:text-zinc-400">· {{ $f->data->translatedFormat('l') }}</span> — {{ $f->descricao }}</span>
                    <button type="button" wire:click="removerFeriado({{ $f->id }})" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Remover</button>
                </li>
            @empty
                <li class="py-4 text-slate-500 dark:text-zinc-400">Nenhum feriado cadastrado.</li>
            @endforelse
        </ul>
    </section>
</div>
