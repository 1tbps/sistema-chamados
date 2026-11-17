@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950';
    $botao = 'rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800';
    $erro = 'mt-1 block text-sm text-red-700 dark:text-red-400';
@endphp
<div class="max-w-4xl space-y-6">
    {{-- Campos fixos do formulário --}}
    <section class="{{ $cartao }} p-6">
        <h2 class="font-display text-xl font-semibold">Campos do formulário de abertura</h2>
        <p class="text-slate-600 dark:text-zinc-400">Escolha o que o funcionário preenche ao abrir um chamado.</p>
        <div class="mt-4 divide-y divide-slate-100 dark:divide-grafite-800">
            @foreach ([['Tipo de problema, assunto e descrição', 'Sempre pedidos'], ['Setor', 'Lista das unidades administrativas'], ['Isso impede o seu trabalho?', 'Define a prioridade inicial']] as [$rotulo, $ajuda])
                <div class="flex items-center justify-between gap-4 py-3">
                    <div><p>{{ $rotulo }}</p><p class="text-sm text-slate-500 dark:text-zinc-400">{{ $ajuda }} · sempre ativo</p></div>
                    <input type="checkbox" checked disabled class="size-5 accent-blue-700 opacity-60" aria-label="{{ $rotulo }} (sempre ativo)">
                </div>
            @endforeach
            @foreach (\App\Livewire\Painel\Configuracoes\TiposECampos::OPCIONAIS as $chave => [$rotulo, $ajuda])
                @php($ligado = \App\Livewire\Painel\Configuracoes\TiposECampos::opcionalLigado($chave))
                <label class="flex cursor-pointer items-center justify-between gap-4 py-3">
                    <span><span class="block">{{ $rotulo }}</span><span class="block text-sm text-slate-500 dark:text-zinc-400">{{ $ajuda }}</span></span>
                    <input type="checkbox" wire:click="alternarOpcional('{{ $chave }}')" @checked($ligado) class="size-5 accent-blue-700">
                </label>
            @endforeach
        </div>
    </section>

    {{-- Tipos de chamado --}}
    <section class="{{ $cartao }} p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-xl font-semibold">Tipos de chamado</h2>
                <p class="text-slate-600 dark:text-zinc-400">Os botões de “Tipo de problema” do portal. Tipo com chamados não é excluído: desative.</p>
            </div>
            <button type="button" wire:click="novoTipo" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Novo tipo</button>
        </div>

        @if ($tipoEditando !== null)
            <form wire:submit="salvarTipo" class="mt-4 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-[1fr_1.5fr_6rem_auto] sm:items-end dark:bg-grafite-950">
                <label><span class="text-sm font-semibold">Nome</span><input type="text" wire:model="tipoNome" maxlength="80" class="{{ $campo }}">@error('tipoNome')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
                <label><span class="text-sm font-semibold">Descrição (dica)</span><input type="text" wire:model="tipoDescricao" maxlength="255" class="{{ $campo }}"></label>
                <label><span class="text-sm font-semibold">Ordem</span><input type="number" wire:model="tipoOrdem" min="0" class="{{ $campo }}"></label>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Salvar</button>
                    <button type="button" wire:click="$set('tipoEditando', null)" class="rounded-xl border border-slate-300 px-4 py-2.5 dark:border-grafite-800">Cancelar</button>
                </div>
            </form>
        @endif

        <ul class="mt-4 divide-y divide-slate-100 dark:divide-grafite-800">
            @foreach ($tipos as $tipo)
                <li wire:key="tipo-{{ $tipo->id }}" class="flex flex-wrap items-center gap-3 py-3 {{ $tipo->ativo ? '' : 'opacity-60' }}">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $tipo->nome }} <span class="text-sm font-normal text-slate-500 dark:text-zinc-400">{{ $tipo->chamados_count }} {{ $tipo->chamados_count === 1 ? 'chamado' : 'chamados' }}{{ $tipo->ativo ? '' : ' · desativado' }}</span></p>
                        <p class="text-sm text-slate-500 dark:text-zinc-400">{{ $tipo->descricao }}</p>
                    </div>
                    <button type="button" wire:click="editarTipo({{ $tipo->id }})" class="{{ $botao }}">Editar</button>
                    <button type="button" wire:click="alternarTipo({{ $tipo->id }})" class="{{ $botao }}">{{ $tipo->ativo ? 'Desativar' : 'Ativar' }}</button>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Campos personalizados --}}
    <section class="{{ $cartao }} p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-xl font-semibold">Campos personalizados</h2>
                <p class="text-slate-600 dark:text-zinc-400">Perguntas extras no formulário, para todos os tipos ou só para um.</p>
            </div>
            <button type="button" wire:click="novoCampo" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Criar campo</button>
        </div>

        @if ($campoEditando !== null)
            <form wire:submit="salvarCampo" class="mt-4 space-y-3 rounded-xl bg-slate-50 p-4 dark:bg-grafite-950">
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="sm:col-span-1"><span class="text-sm font-semibold">Pergunta</span><input type="text" wire:model="campoRotulo" maxlength="100" placeholder="Ex.: Andar" class="{{ $campo }}">@error('campoRotulo')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
                    <label><span class="text-sm font-semibold">Aparece em</span>
                        <select wire:model="campoTipoChamado" class="{{ $campo }}">
                            <option value="">Todos os tipos</option>
                            @foreach ($tipos->where('ativo', true) as $tipo)<option value="{{ $tipo->id }}">Só {{ $tipo->nome }}</option>@endforeach
                        </select></label>
                    <label><span class="text-sm font-semibold">Tipo de resposta</span>
                        <select wire:model.live="campoTipo" class="{{ $campo }}">
                            @foreach (\App\Enums\TipoCampo::cases() as $t)<option value="{{ $t->value }}">{{ $t->rotulo() }}</option>@endforeach
                        </select></label>
                </div>
                @if ($campoTipo === 'lista')
                    <label class="block"><span class="text-sm font-semibold">Opções (uma por linha)</span><textarea wire:model="campoOpcoes" rows="4" class="{{ $campo }}"></textarea>@error('campoOpcoes')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
                @endif
                <div class="grid gap-3 sm:grid-cols-[1fr_6rem]">
                    <label><span class="text-sm font-semibold">Texto de ajuda (opcional)</span><input type="text" wire:model="campoAjuda" maxlength="255" class="{{ $campo }}"></label>
                    <label><span class="text-sm font-semibold">Ordem</span><input type="number" wire:model="campoOrdem" min="0" class="{{ $campo }}"></label>
                </div>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="campoObrigatorio" class="size-4 accent-blue-700"> Obrigatório</label>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Salvar</button>
                    <button type="button" wire:click="$set('campoEditando', null)" class="rounded-xl border border-slate-300 px-4 py-2.5 dark:border-grafite-800">Cancelar</button>
                </div>
            </form>
        @endif

        <ul class="mt-4 divide-y divide-slate-100 dark:divide-grafite-800">
            @forelse ($campos as $c)
                <li wire:key="campo-{{ $c->id }}" class="flex flex-wrap items-center gap-3 py-3 {{ $c->ativo ? '' : 'opacity-60' }}">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $c->rotulo }}{{ $c->obrigatorio ? ' *' : '' }}</p>
                        <p class="text-sm text-slate-500 dark:text-zinc-400">{{ $c->tipo->rotulo() }} · {{ $c->tipoChamado ? 'só '.$c->tipoChamado->nome : 'todos os tipos' }}{{ $c->tipo === \App\Enums\TipoCampo::Lista ? ' · '.implode(', ', $c->opcoes ?? []) : '' }}{{ $c->ativo ? '' : ' · desativado' }}</p>
                    </div>
                    <button type="button" wire:click="editarCampo({{ $c->id }})" class="{{ $botao }}">Editar</button>
                    <button type="button" wire:click="alternarCampo({{ $c->id }})" class="{{ $botao }}">{{ $c->ativo ? 'Desativar' : 'Ativar' }}</button>
                    @if ($c->valores_count === 0)
                        <button type="button" wire:click="excluirCampo({{ $c->id }})" wire:confirm="Excluir o campo “{{ $c->rotulo }}”?" class="rounded-lg border border-red-200 px-3 py-1.5 text-sm text-red-700 hover:bg-red-50 dark:border-red-900/60 dark:text-red-400">Excluir</button>
                    @endif
                </li>
            @empty
                <li class="py-6 text-center text-slate-500 dark:text-zinc-400">Nenhum campo personalizado ainda.</li>
            @endforelse
        </ul>
    </section>
</div>
