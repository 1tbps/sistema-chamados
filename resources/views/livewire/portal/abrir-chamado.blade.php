<section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7 dark:border-grafite-800 dark:bg-grafite-900">
    @if ($abertoNumero)
        {{-- Confirmação --}}
        <div class="py-6 text-center" role="status">
            <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
            </div>
            <h2 class="mt-4 font-display text-2xl font-bold">Chamado #{{ $abertoNumero }} aberto</h2>
            <p class="mt-2 text-slate-600 dark:text-zinc-400">A TI já recebeu o seu pedido. Você acompanha o andamento em "Meus chamados".</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('portal.chamado', $abertoNumero) }}" class="rounded-xl bg-blue-700 px-5 py-2.5 font-semibold text-white hover:bg-blue-800">Acompanhar o chamado</a>
                <button type="button" wire:click="novo" class="rounded-xl border border-slate-300 px-5 py-2.5 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Abrir outro chamado</button>
            </div>
        </div>
    @elseif ($resolvidoPelaBase)
        <div class="py-6 text-center" role="status">
            <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
            </div>
            <h2 class="mt-4 font-display text-2xl font-bold">Que bom que resolveu!</h2>
            <p class="mt-2 text-slate-600 dark:text-zinc-400">Nenhum chamado foi aberto. Se o problema voltar, é só abrir um aqui.</p>
            <button type="button" wire:click="novo" class="mt-6 rounded-xl border border-slate-300 px-5 py-2.5 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Voltar ao formulário</button>
        </div>
    @else
    <form wire:submit="enviar" novalidate>
        <h2 class="font-display text-xl font-semibold">Abrir novo chamado</h2>

        {{-- Tipo de problema --}}
        <fieldset class="mt-6">
            <legend class="text-sm font-semibold">Tipo de problema</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($this->tipos as $tipo)
                    <button type="button" wire:click="escolherTipo({{ $tipo->id }})" aria-pressed="{{ $tipoId === $tipo->id ? 'true' : 'false' }}"
                        class="rounded-full border px-4 py-2 text-[15px] font-medium transition {{ $tipoId === $tipo->id ? 'border-blue-700 bg-blue-700 text-white' : 'border-slate-300 hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800' }}">
                        {{ $tipo->nome }}
                    </button>
                @endforeach
            </div>
            @error('tipoId') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </fieldset>

        {{-- Assunto --}}
        <div class="mt-6">
            <label for="assunto" class="text-sm font-semibold">Assunto</label>
            <input id="assunto" type="text" wire:model.live.debounce.400ms="assunto" maxlength="150" autocomplete="off"
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-950">
            <p class="mt-1.5 text-xs text-slate-500 dark:text-zinc-400">Experimente digitar: impressora, senha ou internet.</p>
            @error('assunto') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Sugestão da base de conhecimento --}}
        @if ($artigo = $this->sugestao)
            <div wire:key="sugestao-{{ $artigo->id }}" class="mt-5 flex gap-4 rounded-2xl border border-blue-200 bg-blue-50 p-5 dark:border-blue-900/60 dark:bg-blue-950/30">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-700 text-white" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold tracking-wider text-blue-700 uppercase dark:text-blue-300">Solução conhecida da base de conhecimento</p>
                    <h3 class="mt-1 text-lg font-semibold">{{ $artigo->titulo }}</h3>
                    <div class="artigo mt-1 text-[15px] text-slate-700 dark:text-zinc-300">{!! $artigo->conteudoHtml() !!}</div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" wire:click="resolveu({{ $artigo->id }})" class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">Resolveu meu problema</button>
                        <button type="button" wire:click="naoResolveu({{ $artigo->id }})" class="rounded-lg border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-grafite-800 dark:bg-grafite-950 dark:text-blue-300 dark:hover:bg-grafite-850">Não resolveu, continuar</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Descrição --}}
        <div class="mt-6">
            <label for="descricao" class="text-sm font-semibold">Descreva o problema</label>
            <textarea id="descricao" wire:model="descricao" rows="4" maxlength="5000" placeholder="O que aconteceu, desde quando, e o que você já tentou fazer."
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 placeholder:text-slate-400 dark:border-grafite-800 dark:bg-grafite-950 dark:placeholder:text-zinc-500"></textarea>
            @error('descricao') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Setor e ramal --}}
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="setorId" class="text-sm font-semibold">Seu setor</label>
                <select id="setorId" wire:model="setorId" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-950">
                    <option value="">Escolha</option>
                    @foreach ($this->setores as $setor)
                        <option value="{{ $setor->id }}" @selected($setorId === $setor->id)>{{ $setor->sigla }} — {{ $setor->nome }}</option>
                    @endforeach
                </select>
                @error('setorId') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            @if ($this->pedeRamal)
            <div>
                <label for="ramal" class="text-sm font-semibold">Ramal para contato</label>
                <input id="ramal" type="text" wire:model="ramal" value="{{ $ramal }}" inputmode="numeric" maxlength="20" placeholder="Ex.: 2041"
                    class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 placeholder:text-slate-400 dark:border-grafite-800 dark:bg-grafite-950 dark:placeholder:text-zinc-500">
                @error('ramal') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            @endif
        </div>

        @if ($this->pedeEquipamento)
            <div class="mt-6">
                <label for="equipamento" class="text-sm font-semibold">Nº de patrimônio ou equipamento <span class="font-normal text-slate-500 dark:text-zinc-400">(se souber)</span></label>
                <input id="equipamento" type="text" wire:model="equipamento" maxlength="150" placeholder="Ex.: 001.052234223-9 ou SUBMPC001"
                    class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 placeholder:text-slate-400 dark:border-grafite-800 dark:bg-grafite-950 dark:placeholder:text-zinc-500">
                @error('equipamento') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
        @endif

        {{-- Campos personalizados (Configurações > Tipos e campos) --}}
        @foreach ($this->campos as $campo)
            @php($id = 'campo-'.$campo->id)
            @php($classe = 'mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-950')
            <div class="mt-6" wire:key="{{ $id }}">
                <label for="{{ $id }}" class="text-sm font-semibold">{{ $campo->rotulo }}@unless ($campo->obrigatorio) <span class="font-normal text-slate-500 dark:text-zinc-400">(opcional)</span>@endunless</label>
                @switch($campo->tipo)
                    @case(\App\Enums\TipoCampo::TextoLongo)
                        <textarea id="{{ $id }}" wire:model="valores.{{ $campo->id }}" rows="3" class="{{ $classe }}"></textarea>
                        @break
                    @case(\App\Enums\TipoCampo::Lista)
                        <select id="{{ $id }}" wire:model="valores.{{ $campo->id }}" class="{{ $classe }}">
                            <option value="">Escolha</option>
                            @foreach ($campo->opcoes ?? [] as $opcao)<option value="{{ $opcao }}">{{ $opcao }}</option>@endforeach
                        </select>
                        @break
                    @case(\App\Enums\TipoCampo::SimNao)
                        <select id="{{ $id }}" wire:model="valores.{{ $campo->id }}" class="{{ $classe }}">
                            <option value="">Escolha</option><option value="sim">Sim</option><option value="nao">Não</option>
                        </select>
                        @break
                    @default
                        <input id="{{ $id }}" wire:model="valores.{{ $campo->id }}" class="{{ $classe }}"
                            type="{{ match ($campo->tipo) { \App\Enums\TipoCampo::Numero => 'number', \App\Enums\TipoCampo::Data => 'date', default => 'text' } }}">
                @endswitch
                @if ($campo->ajuda) <p class="mt-1.5 text-xs text-slate-500 dark:text-zinc-400">{{ $campo->ajuda }}</p> @endif
                @error('valores.'.$campo->id) <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
        @endforeach

        {{-- Impede o trabalho? (sugere a prioridade) --}}
        <fieldset class="mt-6">
            <legend class="text-sm font-semibold">Isso impede o seu trabalho?</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach (\App\Enums\ImpedeTrabalho::cases() as $opcao)
                    <button type="button" wire:click="escolherImpede('{{ $opcao->value }}')" aria-pressed="{{ $impede === $opcao->value ? 'true' : 'false' }}"
                        class="rounded-lg border px-4 py-2.5 text-[15px] font-medium transition {{ $impede === $opcao->value ? 'border-blue-700 bg-blue-700 text-white' : 'border-slate-300 hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800' }}">
                        {{ $opcao->rotulo() }}
                    </button>
                @endforeach
            </div>
            @if ($impede)
                @php($sugerida = \App\Enums\ImpedeTrabalho::from($impede)->prioridadeSugerida())
                <p class="mt-2 text-sm text-slate-600 dark:text-zinc-400" role="status">
                    A TI vai receber o chamado com prioridade <strong>{{ mb_strtolower($sugerida->rotulo()) }}</strong>.
                    @if ($impede === 'sim') Chamados de quem está parado são atendidos primeiro. @endif
                </p>
            @endif
            @error('impede') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </fieldset>

        {{-- Só coordenador e administrador: já mandar para um técnico --}}
        @if ($this->podeAtribuir)
            <div class="mt-6 sm:w-1/2">
                <label for="atendenteId" class="text-sm font-semibold">Quem vai atender</label>
                <select id="atendenteId" wire:model="atendenteId" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-950">
                    <option value="">Ninguém ainda (vai para a fila)</option>
                    <option value="{{ auth()->id() }}">Eu mesmo</option>
                    @foreach ($this->tecnicos as $t)
                        @continue($t->id === auth()->id())
                        <option value="{{ $t->id }}">{{ $t->nome }} ({{ mb_strtolower($t->perfil->rotulo()) }})</option>
                    @endforeach
                </select>
                @error('atendenteId') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
        @endif

        {{-- Funcionário: técnico de preferência (opcional) --}}
        @if ($this->podeEscolher)
            <fieldset class="mt-6">
                <legend class="text-sm font-semibold">Quem você prefere que atenda? <span class="font-normal text-slate-500 dark:text-zinc-400">(opcional)</span></legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button type="button" wire:click="escolherPreferido('')" aria-pressed="{{ $preferidoId === '' ? 'true' : 'false' }}"
                        class="rounded-full border px-4 py-2 text-[15px] font-medium transition {{ $preferidoId === '' ? 'border-blue-700 bg-blue-700 text-white' : 'border-slate-300 hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800' }}">
                        Qualquer técnico disponível
                    </button>
                    @foreach ($this->escolhiveis as $t)
                        @php($marcado = $preferidoId === (string) $t->id)
                        <button type="button" wire:click="escolherPreferido('{{ $t->id }}')" aria-pressed="{{ $marcado ? 'true' : 'false' }}" wire:key="preferido-{{ $t->id }}"
                            class="flex items-center gap-2 rounded-full border py-1 pr-4 pl-1 text-[15px] font-medium transition {{ $marcado ? 'border-blue-700 bg-blue-700 text-white' : 'border-slate-300 hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800' }}">
                            @if ($t->foto_url)
                                <img src="{{ $t->foto_url }}" alt="" class="size-8 rounded-full" referrerpolicy="no-referrer">
                            @else
                                <span @if ($t->cor) style="background-color: {{ $t->cor }}" @endif
                                    class="flex size-8 items-center justify-center rounded-full text-xs font-bold {{ $t->cor ? 'text-white' : 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' }}">{{ $t->iniciais() }}</span>
                            @endif
                            {{ $t->nome }}
                        </button>
                    @endforeach
                </div>
                @if ($preferidoId !== '')
                    <p class="mt-2 text-sm text-slate-600 dark:text-zinc-400" role="status">O chamado vai direto para essa pessoa. Se ela não responder a tempo, volta para a equipe toda.</p>
                @endif
                @error('preferidoId') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </fieldset>
        @endif

        @if ($this->pedeAnexos)
            <div class="mt-6">@include('partials.campo-anexos')</div>
        @endif

        <div class="mt-8 flex flex-col-reverse items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-500 dark:text-zinc-400">Você recebe o número do chamado assim que enviar.</p>
            <button type="submit" wire:loading.attr="disabled" wire:target="enviar"
                class="rounded-xl bg-blue-700 px-6 py-3 font-semibold text-white hover:bg-blue-800 disabled:opacity-60">
                <span wire:loading.remove wire:target="enviar">Enviar chamado</span>
                <span wire:loading wire:target="enviar">Enviando…</span>
            </button>
        </div>
    </form>
    @endif
</section>
