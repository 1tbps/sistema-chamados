@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-950';
    $erro = 'mt-1 block text-sm text-red-700 dark:text-red-400';
@endphp
<form wire:submit="salvar" class="max-w-3xl space-y-6">
    {{-- Para quem --}}
    <section class="{{ $cartao }} p-6">
        <h2 class="font-display text-xl font-semibold">Para quem é o chamado?</h2>
        @if ($this->solicitante)
            <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-4 dark:bg-grafite-950">
                <div>
                    <p class="font-semibold">{{ $this->solicitante->nome }}</p>
                    <p class="text-sm text-slate-500 dark:text-zinc-400">{{ $this->solicitante->email }}{{ $this->solicitante->setor ? ' · '.$this->solicitante->setor->sigla : '' }}</p>
                </div>
                <button type="button" wire:click="trocarPessoa" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm dark:border-grafite-800">Trocar</button>
            </div>
        @elseif ($pessoaNova)
            <p class="mt-1 text-sm text-slate-600 dark:text-zinc-400">A pessoa ainda não entrou no sistema. Ela é cadastrada já liberada; quando entrar com o Google usando este e-mail, verá o chamado.</p>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <label><span class="text-sm font-semibold">Nome</span><input type="text" wire:model="novoNome" maxlength="150" class="{{ $campo }}">@error('novoNome')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
                <label><span class="text-sm font-semibold">E-mail (o da conta Google)</span><input type="email" wire:model="novoEmail" class="{{ $campo }}">@error('novoEmail')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
            </div>
            <button type="button" wire:click="trocarPessoa" class="mt-3 text-sm text-slate-600 underline dark:text-zinc-400">Voltar à busca</button>
        @else
            <label class="mt-3 block">
                <span class="sr-only">Buscar pessoa</span>
                <input type="search" wire:model.live.debounce.300ms="buscaPessoa" placeholder="Digite o nome ou o e-mail" autocomplete="off" class="{{ $campo }}">
            </label>
            @error('solicitanteId') <span class="{{ $erro }}">{{ $message }}</span> @enderror
            @if (mb_strlen(trim($buscaPessoa)) >= 2)
                <ul class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200 dark:divide-grafite-800 dark:border-grafite-800">
                    @foreach ($this->encontrados as $p)
                        <li><button type="button" wire:click="escolherPessoa({{ $p->id }})" class="w-full px-4 py-2.5 text-left hover:bg-slate-50 dark:hover:bg-grafite-800">
                            <span class="font-semibold">{{ $p->nome }}</span> <span class="text-sm text-slate-500 dark:text-zinc-400">{{ $p->email }}{{ $p->setor ? ' · '.$p->setor->sigla : '' }}</span>
                        </button></li>
                    @endforeach
                    <li><button type="button" wire:click="cadastrarPessoa" class="w-full px-4 py-2.5 text-left text-blue-700 hover:bg-slate-50 dark:text-blue-400 dark:hover:bg-grafite-800">+ Não encontrei: cadastrar pessoa pelo e-mail</button></li>
                </ul>
            @endif
        @endif
    </section>

    {{-- O problema --}}
    <section class="{{ $cartao }} space-y-5 p-6">
        <h2 class="font-display text-xl font-semibold">O problema</h2>
        <fieldset>
            <legend class="text-sm font-semibold">Tipo de problema</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($tipos as $tipo)
                    <button type="button" wire:click="$set('tipoId', {{ $tipo->id }})" aria-pressed="{{ $tipoId === $tipo->id ? 'true' : 'false' }}"
                        class="rounded-full border px-4 py-2 text-[15px] font-medium {{ $tipoId === $tipo->id ? 'border-blue-700 bg-blue-700 text-white' : 'border-slate-300 hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800' }}">{{ $tipo->nome }}</button>
                @endforeach
            </div>
            @error('tipoId') <span class="{{ $erro }}">{{ $message }}</span> @enderror
        </fieldset>
        <label class="block"><span class="text-sm font-semibold">Assunto</span><input type="text" wire:model="assunto" maxlength="150" class="{{ $campo }}">@error('assunto')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
        <label class="block"><span class="text-sm font-semibold">Descrição (o que a pessoa relatou)</span><textarea wire:model="descricao" rows="4" maxlength="5000" class="{{ $campo }}"></textarea>@error('descricao')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
        <div class="grid gap-4 sm:grid-cols-2">
            <label><span class="text-sm font-semibold">Setor</span>
                <select wire:model="setorId" class="{{ $campo }}">
                    <option value="">Escolha</option>
                    @foreach ($setores as $setor)<option value="{{ $setor->id }}" @selected($setorId === $setor->id)>{{ $setor->sigla }} — {{ $setor->nome }}</option>@endforeach
                </select>@error('setorId')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
            <label><span class="text-sm font-semibold">Ramal</span><input type="text" wire:model="ramal" value="{{ $ramal }}" maxlength="20" class="{{ $campo }}"></label>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <label><span class="text-sm font-semibold">Isso impede o trabalho?</span>
                <select wire:model.live="impede" class="{{ $campo }}">
                    @foreach (\App\Enums\ImpedeTrabalho::cases() as $op)<option value="{{ $op->value }}">{{ $op->rotulo() }}</option>@endforeach
                </select></label>
            <label><span class="text-sm font-semibold">Prioridade</span>
                <select wire:model="prioridade" class="{{ $campo }}">
                    @foreach (\App\Enums\Prioridade::cases() as $p)<option value="{{ $p->value }}" @selected($prioridade === $p->value)>{{ $p->rotulo() }}</option>@endforeach
                </select></label>
        </div>
        @if ($this->podeAtribuir)
            <label class="block sm:w-1/2"><span class="text-sm font-semibold">Quem vai atender</span>
                <select wire:model="atendenteId" class="{{ $campo }}">
                    <option value="{{ auth()->id() }}">Eu mesmo</option>
                    @foreach ($this->tecnicos as $t)
                        @continue($t->id === auth()->id())
                        <option value="{{ $t->id }}">{{ $t->nome }} ({{ mb_strtolower($t->perfil->rotulo()) }})</option>
                    @endforeach
                    <option value="">Ninguém ainda (vai para a fila)</option>
                </select>@error('atendenteId')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
        @else
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="assumir" class="size-4 accent-blue-700"> Eu vou atender este chamado</label>
        @endif
    </section>

    <div class="flex justify-end gap-3">
        <a href="{{ route('painel.fila') }}" class="rounded-xl border border-slate-300 px-5 py-3 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Cancelar</a>
        <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800 disabled:opacity-60">Abrir chamado</button>
    </div>
</form>
