@php($cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-slate-600 dark:text-zinc-400">Textos que a equipe insere com um clique ao responder. Use os marcadores:
            @foreach (\App\Models\RespostaPronta::MARCADORES as $marca => $explica)
                <code class="rounded bg-slate-100 px-1.5 py-0.5 text-sm dark:bg-grafite-800" title="{{ $explica }}">{{ $marca }}</code>{{ $loop->last ? '.' : '' }}
            @endforeach
        </p>
        <button type="button" wire:click="nova" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Nova resposta</button>
    </div>

    @if ($editando !== null)
        <form wire:submit="salvar" class="{{ $cartao }} space-y-4 p-5">
            <h2 class="font-semibold">{{ $editando ? 'Editar resposta pronta' : 'Nova resposta pronta' }}</h2>
            <div class="grid gap-4 sm:grid-cols-[1fr_14rem_6rem]">
                <label class="block">
                    <span class="text-sm font-semibold">Título</span>
                    <input type="text" wire:model="titulo" maxlength="100" placeholder="Ex.: Impressora: fila limpa" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950">
                    @error('titulo') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Tipo de problema</span>
                    <select wire:model="tipoId" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950">
                        <option value="">Qualquer tipo</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->id }}">{{ $tipo->nome }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Ordem</span>
                    <input type="number" wire:model="ordem" min="0" max="999" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950">
                </label>
            </div>
            <label class="block">
                <span class="text-sm font-semibold">Texto</span>
                <textarea wire:model="corpo" rows="5" maxlength="5000" placeholder="Olá, {nome}! ..." class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950"></textarea>
                @error('corpo') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
            </label>
            <div class="flex gap-2">
                <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Salvar</button>
                <button type="button" wire:click="cancelar" class="rounded-xl border border-slate-300 px-4 py-2.5 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Cancelar</button>
            </div>
        </form>
    @endif

    <div class="{{ $cartao }} divide-y divide-slate-100 dark:divide-grafite-800">
        @forelse ($respostas as $r)
            <div wire:key="rp-{{ $r->id }}" class="flex flex-col gap-3 p-5 sm:flex-row sm:items-start {{ $r->ativo ? '' : 'opacity-60' }}">
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">{{ $r->titulo }}
                        <span class="ml-1 text-sm font-normal text-slate-500 dark:text-zinc-400">{{ $r->tipoChamado?->nome ?? 'Qualquer tipo' }}{{ $r->ativo ? '' : ' · desativada' }}</span></p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-600 dark:text-zinc-400">{{ $r->corpo }}</p>
                </div>
                <div class="flex shrink-0 gap-2 text-sm">
                    <button type="button" wire:click="editar({{ $r->id }})" class="rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Editar</button>
                    <button type="button" wire:click="alternarAtivo({{ $r->id }})" class="rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">{{ $r->ativo ? 'Desativar' : 'Ativar' }}</button>
                    <button type="button" wire:click="excluir({{ $r->id }})" wire:confirm="Excluir a resposta “{{ $r->titulo }}”?" class="rounded-lg border border-red-200 px-3 py-1.5 text-red-700 hover:bg-red-50 dark:border-red-900/60 dark:text-red-400 dark:hover:bg-red-950/30">Excluir</button>
                </div>
            </div>
        @empty
            <p class="p-8 text-center text-slate-500 dark:text-zinc-400">Nenhuma resposta pronta ainda. Crie a primeira com “Nova resposta”.</p>
        @endforelse
    </div>
</div>
