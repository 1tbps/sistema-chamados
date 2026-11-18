@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950';
    $botao = 'rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800';
    $erro = 'mt-1 block text-sm text-red-700 dark:text-red-400';
@endphp
<div class="max-w-5xl space-y-6">
    @if ($aviso)
        <div role="status" class="rounded-xl border px-4 py-3 text-sm {{ $avisoErro ? 'border-orange-200 bg-orange-50 text-orange-900 dark:border-orange-900/60 dark:bg-orange-950/30 dark:text-orange-200' : 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200' }}">{{ $aviso }}</div>
    @endif

    <section class="{{ $cartao }} p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-xl font-semibold">Setores</h2>
                <p class="text-slate-600 dark:text-zinc-400">As unidades que as pessoas escolhem no primeiro acesso e ao abrir chamado. {{ $totalAtivos }} ativos. Setor com pessoas ou chamados não é excluído: desative.</p>
            </div>
            <button type="button" wire:click="novo" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Novo setor</button>
        </div>

        @if ($editando !== null)
            <form wire:submit="salvar" wire:key="setor-form-{{ $editando }}" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'center' }); $el.querySelector('input:not([disabled]), select')?.focus({ preventScroll: true })" class="mt-4 rounded-xl bg-slate-50 p-4 dark:bg-grafite-950">
                <p class="font-semibold">{{ $editando ? 'Editar setor' : 'Novo setor' }}</p>
                <div class="mt-2 grid gap-3 sm:grid-cols-[9rem_minmax(0,1fr)_7rem_10rem]">
                    <label class="block"><span class="text-sm font-semibold">Sigla</span>
                        <input type="text" wire:model="sigla" maxlength="20" autocapitalize="characters" spellcheck="false" placeholder="CGL" class="{{ $campo }} uppercase">
                        @error('sigla')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="text-sm font-semibold">Nome</span>
                        <input type="text" wire:model="nome" maxlength="120" placeholder="COORD. DE GOVERNO LOCAL" class="{{ $campo }} uppercase">
                        @error('nome')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="text-sm font-semibold">Código <span class="font-normal text-slate-500 dark:text-zinc-400">(se tiver)</span></span>
                        <input type="text" wire:model="codigo" inputmode="numeric" maxlength="5" class="{{ $campo }}">
                        @error('codigo')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="text-sm font-semibold">Andar ou local</span>
                        <input type="text" wire:model="andar" maxlength="40" placeholder="2º andar" class="{{ $campo }}">
                        @error('andar')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
                </div>
                <p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">O código é o da lista oficial de unidades administrativas; deixe vazio para unidades mais novas que a lista.</p>
                <div class="mt-3 flex gap-2">
                    <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Salvar</button>
                    <button type="button" wire:click="cancelar" class="rounded-xl border border-slate-300 px-4 py-2.5 dark:border-grafite-800">Cancelar</button>
                </div>
            </form>
        @endif

        <div class="mt-4 flex flex-col gap-3 sm:flex-row">
            <select wire:model.live="filtro" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950" aria-label="Filtro">
                <option value="ativos">Ativos</option>
                <option value="inativos">Desativados</option>
                <option value="todos">Todos</option>
            </select>
            <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Buscar por sigla ou nome" class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950">
        </div>

        <ul class="mt-4 divide-y divide-slate-100 dark:divide-grafite-800">
            @forelse ($setores as $s)
                @php($emUso = $s->pessoas_count + $s->chamados_count > 0)
                <li wire:key="setor-{{ $s->id }}" class="flex flex-wrap items-center gap-3 py-3 {{ $s->ativo ? '' : 'opacity-60' }}">
                    <span class="w-24 shrink-0 font-mono text-sm font-semibold [overflow-wrap:anywhere]">{{ $s->sigla }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="[overflow-wrap:anywhere]">{{ $s->nome }}</p>
                        <p class="text-sm text-slate-500 dark:text-zinc-400">
                            {{ $s->pessoas_count }} {{ $s->pessoas_count === 1 ? 'pessoa' : 'pessoas' }} · {{ $s->chamados_count }} {{ $s->chamados_count === 1 ? 'chamado' : 'chamados' }}{{ $s->codigo ? ' · código '.$s->codigo : ' · sem código' }}{{ $s->andar ? ' · '.$s->andar : '' }}{{ $s->ativo ? '' : ' · desativado' }}
                        </p>
                    </div>
                    <div class="flex gap-1">
                        <button type="button" wire:click="editar({{ $s->id }})" class="{{ $botao }}">Editar</button>
                        <button type="button" wire:click="alternarAtivo({{ $s->id }})"
                            @if ($s->ativo && $s->pessoas_count) wire:confirm="Desativar {{ $s->sigla }}? As {{ $s->pessoas_count }} pessoa(s) dele continuam nele, mas ninguém mais poderá escolhê-lo." @endif
                            class="{{ $botao }}">{{ $s->ativo ? 'Desativar' : 'Reativar' }}</button>
                        @unless ($emUso)
                            <button type="button" wire:click="excluir({{ $s->id }})" wire:confirm="Excluir o setor {{ $s->sigla }}? Ele não tem pessoas nem chamados."
                                class="{{ $botao }} text-red-700 dark:text-red-400">Excluir</button>
                        @endunless
                    </div>
                </li>
            @empty
                <li class="py-8 text-center text-slate-500 dark:text-zinc-400">Nenhum setor encontrado.</li>
            @endforelse
        </ul>
    </section>
</div>
