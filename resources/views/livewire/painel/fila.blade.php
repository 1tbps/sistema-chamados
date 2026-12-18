<div wire:poll.30s.visible>
    {{-- Abas, busca e ordenação --}}
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
        <div class="flex shrink-0 gap-1 overflow-x-auto rounded-xl bg-slate-200/60 p-1 dark:bg-grafite-900" role="tablist" aria-label="Filtrar a fila">
            @foreach ($abas as $chave => $rotulo)
                <button type="button" role="tab" wire:click="$set('aba', '{{ $chave }}')" aria-selected="{{ $aba === $chave ? 'true' : 'false' }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold whitespace-nowrap {{ $aba === $chave ? 'bg-white shadow-sm dark:bg-grafite-800' : 'text-slate-700 hover:bg-white/60 dark:text-zinc-300 dark:hover:bg-grafite-850' }}">
                    {{ $rotulo }} ({{ $contagens[$chave] }})
                </button>
            @endforeach
        </div>
        <label class="relative flex-1">
            <span class="sr-only">Buscar nº, assunto ou pessoa</span>
            <svg class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-slate-400" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" wire:model.live.debounce.400ms="busca" placeholder="Buscar nº, assunto ou pessoa"
                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pr-4 pl-11 placeholder:text-slate-400 dark:border-grafite-800 dark:bg-grafite-900 dark:placeholder:text-zinc-500">
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-zinc-400">
            Situação
            <select wire:model.live="situacao" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-slate-900 dark:border-grafite-800 dark:bg-grafite-900 dark:text-zinc-100">
                @foreach (\App\Livewire\Painel\Fila::SITUACOES as $chave => $rotulo)
                    <option value="{{ $chave }}" @selected($situacao === $chave)>{{ $rotulo }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-zinc-400">
            Ordenar por
            <select wire:model.live="ordem" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-slate-900 dark:border-grafite-800 dark:bg-grafite-900 dark:text-zinc-100">
                @foreach (\App\Livewire\Painel\Fila::ORDENS as $chave => $rotulo)
                    <option value="{{ $chave }}" @selected($ordem === $chave)>{{ $rotulo }}</option>
                @endforeach
            </select>
        </label>
    </div>

    @if ($aviso)
        <div role="status" class="mt-4 rounded-xl border px-4 py-3 text-sm {{ $avisoErro ? 'border-orange-200 bg-orange-50 text-orange-900 dark:border-orange-900/60 dark:bg-orange-950/30 dark:text-orange-200' : 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200' }}">
            {{ $aviso }}
        </div>
    @endif

    {{-- Tabela: 8 por página, com rolagem dentro dela (cabeçalho fixo) --}}
    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900">
        {{-- Celular: um cartão por chamado (a tabela de 7 colunas não cabe) --}}
        <ul class="divide-y divide-slate-100 md:hidden dark:divide-grafite-800">
            @forelse ($chamados as $chamado)
                @php([$prazoTexto, $prazoClasse] = \App\Livewire\Painel\Fila::prazo($chamado))
                <li wire:key="fila-cel-{{ $chamado->id }}" class="px-4 py-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ route('painel.chamado', $chamado) }}" class="min-w-0">
                            <span class="block text-xs text-slate-500 dark:text-zinc-400">#{{ $chamado->numero }}{{ $chamado->tipoChamado ? ' · '.$chamado->tipoChamado->nome : '' }}</span>
                            <span class="block font-semibold leading-snug">{{ $chamado->assunto }}</span>
                        </a>
                        <span class="shrink-0 text-right text-xs whitespace-nowrap {{ $prazoClasse }}">{{ $prazoTexto }}</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">{{ $chamado->solicitante?->nome }}{{ $chamado->setor ? ' · '.$chamado->setor->sigla : '' }}</p>
                    <p class="text-xs text-slate-500 dark:text-zinc-400" title="{{ $chamado->created_at->format('d/m/Y H:i') }}">Aberto {{ Str::lcfirst(\App\Livewire\Painel\Fila::aberto($chamado)) }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @include('partials.selo-prioridade', ['prioridade' => $chamado->prioridade])
                        @include('partials.selo-status', ['status' => $chamado->status])
                        @if ($chamado->atendente)
                            @php($souEu = $chamado->atendente_id === auth()->id())
                            <span class="flex items-center gap-1.5 text-sm">
                                <span class="flex size-6 items-center justify-center rounded-full text-[11px] font-bold {{ $souEu ? 'bg-blue-700 text-white' : 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' }}">{{ $chamado->atendente->iniciais() }}</span>
                                {{ $souEu ? 'Você' : Str::before($chamado->atendente->nome, ' ') }}
                            </span>
                        @elseif ($chamado->status->emAberto())
                            <button type="button" wire:click="assumir({{ $chamado->id }})" wire:loading.attr="disabled" wire:target="assumir({{ $chamado->id }})"
                                class="ml-auto rounded-lg border border-dashed border-orange-400 bg-orange-50 px-3 py-1.5 text-sm font-semibold text-orange-800 hover:bg-orange-100 dark:border-orange-700 dark:bg-orange-950/30 dark:text-orange-300 dark:hover:bg-orange-950/60">
                                Assumir
                            </button>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-5 py-12 text-center">
                    <p class="font-semibold">{{ $soMeus ? 'Nenhum atendimento seu aqui' : ($busca !== '' || $aba !== 'todos' || $situacao !== 'abertos' ? 'Nenhum chamado encontrado' : 'Fila vazia') }}</p>
                    <p class="mt-1 text-slate-500 dark:text-zinc-400">{{ $soMeus ? 'Os chamados que você assumir ou receber aparecem aqui. Tente outra situação ou busca.' : ($busca !== '' || $aba !== 'todos' || $situacao !== 'abertos' ? 'Tente outra aba, situação ou busca.' : 'Nenhum chamado em aberto. Bom trabalho!') }}</p>
                </li>
            @endforelse
        </ul>
        <div class="max-h-[max(20rem,calc(100vh-18rem))] overflow-auto max-md:hidden">
        <table class="w-full min-w-[66rem] text-left text-[15px]">
            <thead class="sticky top-0 z-10 bg-white shadow-[inset_0_-1px_0_var(--color-slate-200)] dark:shadow-[inset_0_-1px_0_var(--color-grafite-800)] text-sm text-slate-500 dark:bg-grafite-900 dark:text-zinc-400">
                <tr class="border-b border-slate-200 dark:border-grafite-800">
                    <th class="px-5 py-3 font-medium">Nº</th>
                    <th class="px-3 py-3 font-medium">Assunto</th>
                    <th class="px-3 py-3 font-medium">Solicitante</th>
                    <th class="px-3 py-3 font-medium">Aberto em</th>
                    <th class="px-3 py-3 font-medium">Prioridade</th>
                    <th class="px-3 py-3 font-medium">Status</th>
                    <th class="px-3 py-3 font-medium">Atendente</th>
                    <th class="px-5 py-3 font-medium">Prazo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-grafite-800">
                @forelse ($chamados as $chamado)
                    @php([$prazoTexto, $prazoClasse] = \App\Livewire\Painel\Fila::prazo($chamado))
                    <tr wire:key="fila-{{ $chamado->id }}" class="hover:bg-slate-50 dark:hover:bg-grafite-850">
                        <td class="px-5 py-3.5 whitespace-nowrap text-slate-600 dark:text-zinc-400"><a href="{{ route('painel.chamado', $chamado) }}" class="hover:underline">#{{ $chamado->numero }}</a></td>
                        <td class="px-3 py-3.5">
                            <a href="{{ route('painel.chamado', $chamado) }}" class="font-semibold leading-snug hover:text-blue-700 hover:underline dark:hover:text-blue-300">{{ $chamado->assunto }}</a>
                            <p class="text-xs text-slate-500 dark:text-zinc-400">{{ $chamado->tipoChamado?->nome }}</p>
                        </td>
                        <td class="px-3 py-3.5">{{ $chamado->solicitante?->nome }}{{ $chamado->setor ? ' · '.$chamado->setor->sigla : '' }}</td>
                        <td class="px-3 py-3.5 whitespace-nowrap text-slate-600 dark:text-zinc-400" title="{{ $chamado->created_at->format('d/m/Y H:i') }}">{{ \App\Livewire\Painel\Fila::aberto($chamado) }}</td>
                        <td class="px-3 py-3.5">@include('partials.selo-prioridade', ['prioridade' => $chamado->prioridade])</td>
                        <td class="px-3 py-3.5">@include('partials.selo-status', ['status' => $chamado->status])</td>
                        <td class="px-3 py-3.5">
                            @if ($chamado->atendente)
                                @php($souEu = $chamado->atendente_id === auth()->id())
                                <span class="flex items-center gap-2 whitespace-nowrap">
                                    <span class="flex size-7 items-center justify-center rounded-full text-xs font-bold {{ $souEu ? 'bg-blue-700 text-white' : 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' }}">{{ $chamado->atendente->iniciais() }}</span>
                                    {{ $souEu ? 'Você ('.Str::before($chamado->atendente->nome, ' ').')' : $chamado->atendente->nome }}
                                </span>
                            @elseif (! $chamado->status->emAberto())
                                <span class="text-slate-400 dark:text-zinc-500">—</span>
                            @else
                                <button type="button" wire:click="assumir({{ $chamado->id }})" wire:loading.attr="disabled" wire:target="assumir({{ $chamado->id }})"
                                    class="rounded-lg border border-dashed border-orange-400 bg-orange-50 px-3 py-1.5 text-sm font-semibold text-orange-800 hover:bg-orange-100 dark:border-orange-700 dark:bg-orange-950/30 dark:text-orange-300 dark:hover:bg-orange-950/60">
                                    Assumir
                                </button>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap {{ $prazoClasse }}">{{ $prazoTexto }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-12 text-center">
                            <p class="font-semibold">{{ $soMeus ? 'Nenhum atendimento seu aqui' : ($busca !== '' || $aba !== 'todos' || $situacao !== 'abertos' ? 'Nenhum chamado encontrado' : 'Fila vazia') }}</p>
                            <p class="mt-1 text-slate-500 dark:text-zinc-400">{{ $soMeus ? 'Os chamados que você assumir ou receber aparecem aqui. Tente outra situação ou busca.' : ($busca !== '' || $aba !== 'todos' || $situacao !== 'abertos' ? 'Tente outra aba, situação ou busca.' : 'Nenhum chamado em aberto. Bom trabalho!') }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        @if ($chamados->total())
            <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500 dark:border-grafite-800 dark:text-zinc-400">
                @if ($chamados->hasPages())
                    {{ $chamados->links('partials.paginacao', ['scrollTo' => false]) }}
                @else
                    Mostrando {{ $chamados->count() }} {{ $chamados->total() === 1 ? 'chamado' : 'chamados' }}
                @endif
            </div>
        @endif
    </div>
</div>
