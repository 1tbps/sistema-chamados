@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950';
    $erro = 'mt-1 block text-sm text-red-700 dark:text-red-400';
    $seloSituacao = function ($a) {
        return match (true) {
            $a->situacao === \App\Enums\SituacaoArtigo::Publicado && $a->visibilidade === \App\Enums\VisibilidadeArtigo::Publico => ['Público', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'],
            $a->situacao === \App\Enums\SituacaoArtigo::Publicado => ['Interno TI', 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300'],
            $a->situacao === \App\Enums\SituacaoArtigo::AguardandoAprovacao => ['Aguardando aprovação', 'bg-orange-50 text-orange-800 dark:bg-orange-950/50 dark:text-orange-300'],
            $a->situacao === \App\Enums\SituacaoArtigo::Arquivado => ['Arquivado', 'bg-slate-100 text-slate-500 dark:bg-grafite-800 dark:text-zinc-400'],
            default => ['Rascunho', 'bg-slate-100 text-slate-600 dark:bg-grafite-800 dark:text-zinc-300'],
        };
    };
@endphp
<div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_28rem]">
    {{-- Lista --}}
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex max-w-full min-w-0 gap-1 overflow-x-auto rounded-xl bg-slate-200/60 p-1 dark:bg-grafite-900" role="tablist" aria-label="Filtrar artigos">
                @foreach (\App\Livewire\Painel\BaseConhecimento::ABAS as $chave => $rotulo)
                    <button type="button" role="tab" wire:click="$set('aba', '{{ $chave }}')" aria-selected="{{ $aba === $chave ? 'true' : 'false' }}"
                        class="rounded-lg px-3 py-2 text-sm font-semibold whitespace-nowrap {{ $aba === $chave ? 'bg-white shadow-sm dark:bg-grafite-800' : 'text-slate-700 dark:text-zinc-300' }}">
                        {{ $rotulo }}{{ $chave === 'aprovacao' && $pendentes ? ' ('.$pendentes.')' : '' }}
                    </button>
                @endforeach
            </div>
            <button type="button" wire:click="novo" class="ml-auto flex items-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Novo artigo
            </button>
        </div>
        <input type="search" wire:model.live.debounce.400ms="busca" placeholder="Buscar artigos" aria-label="Buscar artigos" class="{{ $campo }} mt-3">

        <div class="mt-4 space-y-3">
            @forelse ($artigos as $a)
                @php([$seloTexto, $seloClasse] = $seloSituacao($a))
                <button type="button" wire:key="artigo-{{ $a->id }}" wire:click="editar({{ $a->id }})"
                    class="block w-full {{ $cartao }} p-4 text-left hover:border-slate-300 dark:hover:border-zinc-700 {{ $editando === $a->id ? 'ring-2 ring-blue-700' : '' }}">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ $a->titulo }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $seloClasse }}">{{ $seloTexto }}</span>
                    </span>
                    <span class="mt-1 block truncate text-sm text-slate-600 dark:text-zinc-400">{{ Str::limit(trim(str_replace(['**', '__', '`'], '', preg_replace('/^\s*\d+\.\s*/m', '', strip_tags($a->conteudo)))), 120) }}</span>
                    <span class="mt-1 block text-xs text-slate-500 dark:text-zinc-400">
                        {{ $a->tipoChamado?->nome ?? 'Geral' }} · {{ $a->autor?->nome }} · atualizado em {{ $a->updated_at->format('d/m') }}{{ $a->resolveu_sem_chamado ? ' · resolveu '.$a->resolveu_sem_chamado.' sem chamado' : '' }}{{ $a->visualizacoes ? ' · '.$a->visualizacoes.' leituras' : '' }}
                    </span>
                </button>
            @empty
                <p class="{{ $cartao }} p-8 text-center text-slate-500 dark:text-zinc-400">Nenhum artigo aqui.</p>
            @endforelse
        </div>
    </div>

    {{-- Editor --}}
    @if ($editando !== null)
        <form wire:submit="salvar('publicar')" class="{{ $cartao }} space-y-4 p-6 xl:sticky xl:top-6">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display text-xl font-semibold">{{ $editando ? 'Editar artigo' : 'Novo artigo' }}</h2>
                <button type="button" wire:click="fechar" class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100 dark:hover:bg-grafite-800" aria-label="Fechar editor">×</button>
            </div>
            @if ($aviso)
                <p role="status" class="rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200">{{ $aviso }}</p>
            @endif
            @if ($atual)
                @php([$seloTexto, $seloClasse] = $seloSituacao($atual))
                <p class="text-sm text-slate-500 dark:text-zinc-400">
                    Situação: <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $seloClasse }}">{{ $seloTexto }}</span>
                    @if ($atual->aprovadoPor) · aprovado por {{ $atual->aprovadoPor->nome }} @endif
                    @if ($atual->chamadoOrigem) · veio do chamado <a class="underline" href="{{ route('painel.chamado', $atual->chamadoOrigem) }}">#{{ $atual->chamadoOrigem->numero }}</a> @endif
                </p>
            @elseif ($chamadoOrigemId)
                <p class="text-sm text-slate-500 dark:text-zinc-400">Rascunho feito a partir da solução de um chamado. Revise o texto antes de publicar.</p>
            @endif

            <label class="block"><span class="text-sm font-semibold">Título</span><input type="text" wire:model="titulo" value="{{ $titulo }}" maxlength="200" class="{{ $campo }}">@error('titulo')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
            <label class="block"><span class="text-sm font-semibold">Categoria</span>
                <select wire:model="tipoId" class="{{ $campo }}"><option value="">Geral</option>@foreach ($tipos as $t)<option value="{{ $t->id }}" @selected($tipoId === $t->id)>{{ $t->nome }}</option>@endforeach</select></label>
            <fieldset>
                <legend class="text-sm font-semibold">Quem pode ver</legend>
                <div class="mt-1 flex w-fit gap-1 rounded-xl bg-slate-100 p-1 dark:bg-grafite-950">
                    @foreach (['publico' => 'Público', 'interno' => 'Interno TI'] as $v => $r)
                        <button type="button" wire:click="$set('visibilidade', '{{ $v }}')" aria-pressed="{{ $visibilidade === $v ? 'true' : 'false' }}"
                            class="rounded-lg px-4 py-2 text-sm font-semibold {{ $visibilidade === $v ? 'bg-white shadow-sm dark:bg-grafite-800' : 'text-slate-600 dark:text-zinc-400' }}">{{ $r }}</button>
                    @endforeach
                </div>
                <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">{{ $visibilidade === 'publico' ? 'Aparece para os funcionários no portal e como sugestão ao abrir chamado.' : 'Só a equipe da TI vê, na tela do chamado.' }}</p>
            </fieldset>
            <label class="block"><span class="text-sm font-semibold">Palavras-chave</span><input type="text" wire:model="palavrasChave" value="{{ $palavrasChave }}" placeholder="impressora, imprimir, fila, toner" class="{{ $campo }}">
                <span class="mt-1 block text-sm text-slate-500 dark:text-zinc-400">Separadas por vírgula. Ajudam a sugerir o artigo enquanto a pessoa digita o problema.</span></label>
            <label class="block"><span class="text-sm font-semibold">Passo a passo</span>
                <textarea wire:model.live.debounce.600ms="conteudo" rows="9" class="{{ $campo }} font-mono text-sm" placeholder="1. Confira se a impressora está ligada.&#10;2. ...">{{ $conteudo }}</textarea>
                <span class="mt-1 block text-sm text-slate-500 dark:text-zinc-400">Numere os passos (1. 2. 3.). <code>**texto**</code> deixa em negrito. Endereços (http://... ou www....) viram links; para dar um nome ao link: <code>[Portal SD-WAN](http://endereco)</code>.</span>
                @error('conteudo')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
            @if (trim($conteudo) !== '')
                <div>
                    <p class="text-sm font-semibold">Como fica para quem lê</p>
                    <div class="artigo mt-1 max-h-96 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-4 text-[15px] dark:border-grafite-800 dark:bg-grafite-950">{!! \App\Models\Artigo::markdownParaHtml($conteudo) !!}</div>
                </div>
            @endif

            <div class="flex flex-wrap justify-end gap-2">
                @if ($atual && $atual->situacao !== \App\Enums\SituacaoArtigo::Arquivado)
                    @can('coordenar')
                        <button type="button" wire:click="arquivar({{ $atual->id }})" wire:confirm="Arquivar este artigo?" class="mr-auto rounded-xl px-3 py-2.5 text-sm text-slate-600 underline dark:text-zinc-400">Arquivar</button>
                    @endcan
                @endif
                <button type="button" wire:click="salvar('rascunho')" class="rounded-xl border border-slate-300 px-4 py-2.5 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Salvar rascunho</button>
                <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">@can('coordenar') Publicar @else Enviar para aprovação @endcan</button>
            </div>
        </form>
    @else
        <div class="{{ $cartao }} hidden p-8 text-center text-slate-500 xl:block dark:text-zinc-400">Escolha um artigo para editar ou crie um novo.</div>
    @endif
</div>
