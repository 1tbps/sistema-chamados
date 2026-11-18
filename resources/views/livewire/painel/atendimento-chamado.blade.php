@use('App\Enums\StatusChamado')
@use('App\Enums\Prioridade')
@use('App\Support\Datas')
@php
    $eu = auth()->user();
    $status = $chamado->status;
    $fechado = $status === StatusChamado::Fechado;
    $concluido = in_array($status, [StatusChamado::Resolvido, StatusChamado::Fechado], true);
    $meu = $chamado->atendente_id === $eu->id;
    $avatar = function ($pessoa, $ti = false, $tamanho = 'size-10') {
        $cor = $ti ? 'bg-blue-700 text-white' : 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300';
        return $pessoa?->foto_url
            ? '<img src="'.e($pessoa->foto_url).'" alt="" class="'.$tamanho.' shrink-0 rounded-full" referrerpolicy="no-referrer">'
            : '<span class="flex '.$tamanho.' shrink-0 items-center justify-center rounded-full text-sm font-bold '.$cor.'">'.e($pessoa?->iniciais() ?? '?').'</span>';
    };
    $botao = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:hover:bg-grafite-800';
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
@endphp
<div wire:poll.20s.visible>
    <nav class="text-sm text-slate-500 dark:text-zinc-400" aria-label="Caminho">
        <a href="{{ route('painel.fila') }}" class="underline hover:text-slate-800 dark:hover:text-zinc-200">Fila de chamados</a> / #{{ $chamado->numero }}
    </nav>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="font-display text-2xl font-bold sm:text-3xl">{{ $chamado->assunto }}</h1>
        @include('partials.selo-status', ['status' => $status])
        @include('partials.selo-prioridade', ['prioridade' => $chamado->prioridade])
    </div>

    {{-- Ações --}}
    <div class="mt-4 flex flex-wrap gap-2">
        @if (! $chamado->atendente_id && ! $concluido)
            <button type="button" wire:click="assumir" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Assumir</button>
        @endif
        @unless ($concluido)
            <button type="button" wire:click="$toggle('transferindo')" class="{{ $botao }}">Transferir</button>
            <button type="button" wire:click="$toggle('mesclando')" class="{{ $botao }}">Mesclar</button>
            <button type="button" wire:click="$set('resolvendo', true)" class="rounded-xl bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">Marcar como resolvido</button>
        @else
            <button type="button" wire:click="reabrir" class="{{ $botao }}">Reabrir</button>
        @endunless
    </div>

    @if ($aviso)
        <div role="status" class="mt-4 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-900 dark:border-orange-900/60 dark:bg-orange-950/30 dark:text-orange-200">{{ $aviso }}</div>
    @endif

    @if ($transferindo)
        <form wire:submit="transferir" class="mt-4 flex flex-wrap items-end gap-3 {{ $cartao }} p-4">
            <label class="flex-1">
                <span class="text-sm font-semibold">Transferir para</span>
                <select wire:model="transferirPara" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950">
                    <option value="">Escolha um técnico</option>
                    @foreach ($tecnicos as $tecnico)
                        @continue($tecnico->id === $chamado->atendente_id)
                        <option value="{{ $tecnico->id }}">{{ $tecnico->nome }}{{ $tecnico->id === $eu->id ? ' (você)' : '' }}</option>
                    @endforeach
                </select>
                @error('transferirPara') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </label>
            <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Transferir</button>
            <button type="button" wire:click="$set('transferindo', false)" class="{{ $botao }}">Cancelar</button>
        </form>
    @endif

    @if ($mesclando)
        <form wire:submit="mesclar" class="mt-4 {{ $cartao }} p-4">
            <label for="mesclarCom" class="text-sm font-semibold">Juntar este chamado a qual? (o principal, em aberto)</label>
            <p class="text-sm text-slate-500 dark:text-zinc-400">Use quando duas pessoas abriram chamado pelo mesmo problema. Este será encerrado e a conversa segue no principal; quem abriu este é avisado e, quando o principal for resolvido, também.</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <input id="mesclarCom" type="text" wire:model="mesclarCom" placeholder="Ex.: 2026-0155" class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950">
                <button type="submit" wire:confirm="Juntar o #{{ $chamado->numero }} ao chamado informado? Este será encerrado." class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Mesclar</button>
                <button type="button" wire:click="$set('mesclando', false)" class="{{ $botao }}">Cancelar</button>
            </div>
            @error('mesclarCom') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </form>
    @endif

    @if ($resolvendo)
        <form wire:submit="resolver" class="mt-4 {{ $cartao }} border-emerald-200 p-4 dark:border-emerald-900/60">
            <label for="solucao" class="text-sm font-semibold">O que foi feito para resolver? (passo a passo)</label>
            <p class="text-sm text-slate-500 dark:text-zinc-400">Descreva o procedimento: ele vai para a base de conhecimento (Interno TI) para toda a equipe. A pessoa recebe a confirmação para encerrar.</p>
            <textarea id="solucao" wire:model="solucao" rows="5" maxlength="5000" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-950"></textarea>
            @error('solucao') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            <div class="mt-3 flex gap-2">
                <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">Resolver</button>
                <button type="button" wire:click="$set('resolvendo', false)" class="{{ $botao }}">Cancelar</button>
            </div>
        </form>
    @endif

    {{-- Quem está atendendo / quem está vendo --}}
    <div class="mt-4 flex flex-wrap items-center gap-3 {{ $cartao }} px-4 py-3 text-[15px]">
        @if ($chamado->atendente)
            {!! $avatar($chamado->atendente, true, 'size-8') !!}
            <p class="flex-1">
                @if ($meu)
                    <strong>Você está atendendo</strong> este chamado desde {{ Datas::hora($chamado->atribuido_em) }}. Para os outros técnicos, ele aparece como seu na fila.
                @else
                    <strong>{{ $chamado->atendente->nome }}</strong> está atendendo este chamado desde {{ Datas::hora($chamado->atribuido_em) }}.
                @endif
            </p>
        @else
            <p class="flex-1"><strong>Ninguém está atendendo.</strong> Ao responder, você assume o chamado.</p>
        @endif
        @foreach ($vendo as $pessoa)
            <span class="flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-sm text-slate-600 dark:bg-grafite-800 dark:text-zinc-300">
                <span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>{{ $pessoa->nome }} também está vendo agora
            </span>
        @endforeach
    </div>

    @if ($chamado->mescladoEm)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">
            Juntado ao <a class="font-semibold underline" href="{{ route('painel.chamado', $chamado->mescladoEm) }}">#{{ $chamado->mescladoEm->numero }}</a>. A conversa continua por lá.
        </div>
    @endif

    @if ($chamado->mesclados->isNotEmpty())
        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm dark:border-grafite-800 dark:bg-grafite-900">
            Juntados a este:
            @foreach ($chamado->mesclados as $m)
                <a class="font-semibold underline" href="{{ route('painel.chamado', $m) }}">#{{ $m->numero }}</a> ({{ $m->solicitante?->nome }}){{ $loop->last ? '' : ',' }}
            @endforeach
        </div>
    @endif

    <div class="mt-5 grid items-start gap-5 xl:grid-cols-[1fr_19rem]">
        {{-- Conversa --}}
        <div class="space-y-4">
            <article class="flex gap-4 {{ $cartao }} p-5">
                {!! $avatar($chamado->solicitante) !!}
                <div class="min-w-0">
                    <p class="text-sm"><strong class="text-base font-semibold">{{ $chamado->solicitante?->nome }}</strong>
                        <span class="text-slate-500 dark:text-zinc-400">{{ $chamado->setor?->sigla }} · abriu o chamado · {{ Datas::curta($chamado->created_at) }}</span></p>
                    <p class="mt-1 whitespace-pre-line break-words">{{ $chamado->descricao }}</p>
                    @include('partials.lista-anexos', ['anexos' => $chamado->anexos->whereNull('mensagem_id')])
                </div>
            </article>

            @foreach ($linha as $entrada)
                @if ($entrada['tipo'] === 'evento')
                    <p wire:key="e-{{ $entrada['item']->id }}" class="text-center text-sm text-slate-500 dark:text-zinc-400">
                        {{ \App\Livewire\Painel\AtendimentoChamado::textoEvento($entrada['item']) }} · {{ Datas::hora($entrada['quando']) }}
                    </p>
                @else
                    @php($m = $entrada['item'])
                    @if ($m->tipo === \App\Enums\TipoMensagem::NotaInterna)
                        <article wire:key="m-{{ $m->id }}" class="rounded-2xl border border-yellow-300 bg-yellow-50 p-5 dark:border-yellow-900/60 dark:bg-yellow-950/20">
                            <p class="text-sm"><span class="font-bold tracking-wide text-yellow-800 uppercase dark:text-yellow-300">Nota interna · só a equipe de TI vê</span>
                                <span class="text-yellow-800 dark:text-yellow-300">{{ $m->autor?->nome }} · {{ Datas::hora($m->created_at) }}</span></p>
                            <p class="mt-1 whitespace-pre-line break-words text-slate-900 dark:text-zinc-100">{{ $m->corpo }}</p>
                            @include('partials.lista-anexos', ['anexos' => $m->anexos])
                        </article>
                    @else
                        @php($daTi = $m->autor_id !== $chamado->solicitante_id)
                        <article wire:key="m-{{ $m->id }}" class="flex gap-4 {{ $cartao }} p-5">
                            {!! $avatar($m->autor, $daTi) !!}
                            <div class="min-w-0">
                                <p class="text-sm"><strong class="text-base font-semibold">{{ $m->autor?->nome }}</strong>
                                    <span class="text-slate-500 dark:text-zinc-400">{{ $daTi ? 'TI · respondeu' : 'respondeu' }} · {{ Datas::hora($m->created_at) }}</span></p>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $m->corpo }}</p>
                                @include('partials.lista-anexos', ['anexos' => $m->anexos])
                            </div>
                        </article>
                    @endif
                @endif
            @endforeach

            @if ($chamado->solucao && $concluido)
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-900/60 dark:bg-emerald-950/30">
                    <p class="text-sm font-bold text-emerald-800 uppercase dark:text-emerald-300">Solução registrada</p>
                    <p class="mt-1 whitespace-pre-line">{{ $chamado->solucao }}</p>
                    @php($artigoDaSolucao = \App\Models\Artigo::where('chamado_origem_id', $chamado->id)->first())
                    @if ($artigoDaSolucao)
                        <a href="{{ route('painel.base', ['artigo' => $artigoDaSolucao->id]) }}" class="mt-3 inline-block rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-grafite-900 dark:text-emerald-300">Ver na base de conhecimento</a>
                    @else
                        <a href="{{ route('painel.base', ['do_chamado' => $chamado->numero]) }}" class="mt-3 inline-block rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-grafite-900 dark:text-emerald-300">Salvar esta solução na base</a>
                    @endif
                </div>
            @endif

            {{-- Responder / nota interna --}}
            @if ($fechado)
                <div class="{{ $cartao }} p-5 text-center text-slate-600 dark:text-zinc-400">Chamado encerrado. Para continuar, use "Reabrir".</div>
            @else
                <form wire:submit="enviar" class="{{ $cartao }} p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex w-fit gap-1 rounded-xl bg-slate-100 p-1 dark:bg-grafite-950" role="tablist">
                        <button type="button" role="tab" wire:click="$set('modo', 'resposta')" aria-selected="{{ $modo === 'resposta' ? 'true' : 'false' }}"
                            class="rounded-lg px-3.5 py-2 text-sm font-semibold {{ $modo === 'resposta' ? 'bg-white shadow-sm dark:bg-grafite-800' : 'text-slate-600 dark:text-zinc-400' }}">Responder ao funcionário</button>
                        <button type="button" role="tab" wire:click="$set('modo', 'nota')" aria-selected="{{ $modo === 'nota' ? 'true' : 'false' }}"
                            class="rounded-lg px-3.5 py-2 text-sm font-semibold {{ $modo === 'nota' ? 'bg-yellow-100 text-yellow-900 shadow-sm dark:bg-yellow-950/50 dark:text-yellow-200' : 'text-slate-600 dark:text-zinc-400' }}">Nota interna</button>
                    </div>
                    @if ($respostasProntas->isNotEmpty())
                        <div class="relative" x-data="{ aberto: false }" @click.outside="aberto = false" @keydown.escape.window="aberto = false">
                            <button type="button" @click="aberto = ! aberto" :aria-expanded="aberto"
                                class="flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100 dark:border-blue-900/60 dark:bg-blue-950/30 dark:text-blue-300">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                Respostas prontas
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-show="aberto" x-cloak x-transition.opacity
                                class="absolute right-0 z-20 mt-2 max-h-96 w-[22rem] max-w-[calc(100vw-2rem)] overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 shadow-xl dark:border-grafite-800 dark:bg-grafite-850">
                                <p class="px-2 py-1.5 text-xs font-bold tracking-wider text-slate-500 uppercase dark:text-zinc-400">Clique para inserir</p>
                                @foreach ($respostasProntas as $pronta)
                                    <button type="button" wire:click="usarResposta({{ $pronta->id }})" @click="aberto = false"
                                        class="mt-1 block w-full rounded-lg bg-slate-50 px-3 py-2 text-left hover:bg-slate-100 dark:bg-grafite-900 dark:hover:bg-grafite-800">
                                        <span class="block text-sm font-semibold">{{ $pronta->titulo }}</span>
                                        <span class="block truncate text-xs text-slate-500 dark:text-zinc-400">{{ Str::limit($pronta->corpo, 80) }}</span>
                                    </button>
                                @endforeach
                                <a href="{{ route('painel.respostas') }}" class="mt-1 block px-3 py-2 text-xs text-blue-700 underline dark:text-blue-400">Gerenciar respostas prontas</a>
                            </div>
                        </div>
                    @endif
                    </div>
                    <label for="texto" class="mt-4 block text-sm font-semibold">
                        @if ($modo === 'nota')
                            Nota interna (só a equipe de TI vê)
                        @else
                            Resposta para {{ $chamado->solicitante?->nome }} (a pessoa vê no portal)
                        @endif
                    </label>
                    <textarea id="texto" wire:model="texto" rows="4" maxlength="10000"
                        placeholder="{{ $modo === 'nota' ? 'Anotação para a equipe: o que já foi verificado, próximos passos...' : 'Escreva sua resposta.' }}"
                        class="mt-2 w-full rounded-xl border px-4 py-3 placeholder:text-slate-400 dark:placeholder:text-zinc-500 {{ $modo === 'nota' ? 'border-yellow-300 bg-yellow-50 dark:border-yellow-900/60 dark:bg-yellow-950/20' : 'border-slate-300 bg-white dark:border-grafite-800 dark:bg-grafite-950' }}"></textarea>
                    @error('texto') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                    <div class="mt-3">@include('partials.campo-anexos', ['titulo' => 'Anexar arquivo'])</div>
                    <div class="mt-3 flex flex-wrap items-center justify-end gap-3">
                        @if ($modo === 'resposta')
                            <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-zinc-400">
                                Depois de enviar:
                                <select wire:model="depois" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-slate-900 dark:border-grafite-800 dark:bg-grafite-950 dark:text-zinc-100">
                                    <option value="manter">Manter em atendimento</option>
                                    <option value="aguardar">Aguardar o funcionário</option>
                                    <option value="resolver">Marcar como resolvido</option>
                                </select>
                            </label>
                        @endif
                        <button type="submit" wire:loading.attr="disabled" wire:target="enviar"
                            class="rounded-xl px-5 py-2.5 font-semibold text-white disabled:opacity-60 {{ $modo === 'nota' ? 'bg-yellow-700 hover:bg-yellow-800' : 'bg-blue-700 hover:bg-blue-800' }}">
                            {{ $modo === 'nota' ? 'Salvar nota' : 'Enviar resposta' }}
                        </button>
                    </div>
                </form>
            @endif
        </div>

        {{-- Lateral --}}
        <aside class="space-y-5">
            <section class="{{ $cartao }} p-5">
                @php($prazoSla = \App\Models\PrazoSla::para($chamado->prioridade))
                @php($consumido = \App\Support\Sla::consumido($chamado))
                <div class="flex items-baseline justify-between gap-2">
                    <h2 class="font-semibold">Prazo de solução</h2>
                    @if ($chamado->solucao_ate && ! $concluido)
                        @php([$prazoTexto, $prazoClasse] = \App\Livewire\Painel\Fila::prazo($chamado))
                        <span class="text-sm {{ $prazoClasse ?: 'text-slate-600 dark:text-zinc-400' }}">{{ $prazoTexto }}</span>
                    @endif
                </div>
                @if ($concluido)
                    <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">{{ $status === StatusChamado::Resolvido ? 'Cronômetro parado: aguardando a confirmação da pessoa.' : 'Chamado encerrado.' }}</p>
                @elseif ($chamado->solucao_ate)
                    @if ($consumido !== null)
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-grafite-800" role="progressbar" aria-valuenow="{{ min(100, $consumido) }}" aria-valuemin="0" aria-valuemax="100" aria-label="Prazo consumido">
                            <div class="h-full rounded-full {{ $consumido >= 100 ? 'bg-red-600' : ($consumido >= 75 ? 'bg-orange-500' : 'bg-emerald-600') }}" style="width: {{ min(100, $consumido) }}%"></div>
                        </div>
                    @endif
                    <p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">
                        Prioridade {{ mb_strtolower($chamado->prioridade->rotulo()) }}: resolver em até {{ $prazoSla ? \App\Support\Sla::descrever($prazoSla->solucao_min) : '—' }} · até {{ Datas::curta($chamado->solucao_ate) }}
                    </p>
                    @if ($chamado->sla_pausado_desde)
                        <p class="mt-1 text-sm font-medium text-slate-600 dark:text-zinc-300">Pausado desde {{ Datas::curta($chamado->sla_pausado_desde) }} (aguardando o funcionário).</p>
                    @endif
                    @if ($chamado->primeira_resposta_ate)
                        <p class="mt-2 text-sm {{ ! $chamado->primeira_resposta_em && $chamado->primeira_resposta_ate->isPast() ? 'font-semibold text-orange-700 dark:text-orange-400' : 'text-slate-500 dark:text-zinc-400' }}">
                            Primeira resposta:
                            @if ($chamado->primeira_resposta_em)
                                feita {{ Datas::curta($chamado->primeira_resposta_em) }}{{ $chamado->primeira_resposta_em->greaterThan($chamado->primeira_resposta_ate) ? ' (fora do prazo)' : ' (no prazo)' }}
                            @else
                                até {{ Datas::curta($chamado->primeira_resposta_ate) }}
                            @endif
                        </p>
                    @endif
                @else
                    <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Sem prazo definido.</p>
                @endif
            </section>

            <section class="{{ $cartao }} p-5">
                <h2 class="font-semibold">Detalhes</h2>
                <dl class="mt-3 grid grid-cols-[6.5rem_minmax(0,1fr)] [&>dd]:min-w-0 [&>dd]:[overflow-wrap:anywhere] [&>dt]:[overflow-wrap:anywhere] items-center gap-x-3 gap-y-2 text-sm">
                    <dt class="text-slate-500 dark:text-zinc-400">Status</dt><dd>{{ $status->rotulo() }}</dd>
                    <dt class="text-slate-500 dark:text-zinc-400"><label for="prioridade">Prioridade</label></dt>
                    <dd>
                        <select id="prioridade" wire:change="mudarPrioridade($event.target.value)" @disabled($fechado)
                            class="w-full min-w-0 max-w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 dark:border-grafite-800 dark:bg-grafite-950">
                            @foreach (Prioridade::cases() as $p)
                                <option value="{{ $p->value }}" @selected($chamado->prioridade === $p)>{{ $p->rotulo() }}{{ $chamado->prioridade_sugerida === $p ? ' (sugerida)' : '' }}</option>
                            @endforeach
                        </select>
                    </dd>
                    @if ($chamado->prioridade_sugerida && $chamado->impede_trabalho)
                        <dd class="col-start-2 -mt-1 text-xs text-slate-500 dark:text-zinc-400">
                            Sugerida: {{ $chamado->prioridade_sugerida->rotulo() }}, porque a pessoa respondeu “{{ $chamado->impede_trabalho->rotulo() }}” para “Isso impede o seu trabalho?”{{ $chamado->prioridade !== $chamado->prioridade_sugerida ? ' · alterada pela TI' : '' }}
                        </dd>
                    @endif
                    <dt class="text-slate-500 dark:text-zinc-400">Atendente</dt><dd>{{ $chamado->atendente ? $chamado->atendente->nome.($meu ? ' (você)' : '') : '—' }}</dd>
                    <dt class="text-slate-500 dark:text-zinc-400">Tipo</dt><dd>{{ $chamado->tipoChamado?->nome }}</dd>
                    @if ($chamado->equipamento)
                        <dt class="text-slate-500 dark:text-zinc-400">Equipamento</dt><dd>{{ $chamado->equipamento }}</dd>
                    @endif
                    @foreach ($chamado->valoresCampos as $v)
                        <dt class="text-slate-500 dark:text-zinc-400">{{ $v->campo->rotulo }}</dt><dd class="break-words">{{ $v->campo->formatar($v->valor) }}</dd>
                    @endforeach
                    @if ($chamado->ip_origem)
                        <dt class="text-slate-500 dark:text-zinc-400">Computador</dt>
                        <dd class="break-all" title="Computador de onde o chamado foi aberto (só a TI vê)">
                            @if ($chamado->maquina)
                                <strong class="font-semibold">{{ Str::before($chamado->maquina, '.') }}</strong>
                                <span class="block text-xs text-slate-500 dark:text-zinc-400">{{ $chamado->maquina }} · {{ $chamado->ip_origem }}</span>
                            @else
                                {{ $chamado->ip_origem }}
                            @endif
                        </dd>
                    @endif
                    <dt class="text-slate-500 dark:text-zinc-400">Impede?</dt><dd>{{ $chamado->impede_trabalho?->rotulo() }}</dd>
                    <dt class="text-slate-500 dark:text-zinc-400">Aberto em</dt><dd>{{ $chamado->created_at->format('d/m, H:i') }}</dd>
                    <dt class="text-slate-500 dark:text-zinc-400">Origem</dt><dd>{{ $chamado->origem?->rotulo() }}</dd>
                </dl>
            </section>

            <section class="{{ $cartao }} p-5">
                <h2 class="font-semibold">Solicitante</h2>
                <div class="mt-3 flex items-center gap-3">
                    {!! $avatar($chamado->solicitante) !!}
                    <div class="min-w-0 leading-tight">
                        <p class="font-semibold">{{ $chamado->solicitante?->nome }}</p>
                        <p class="text-sm text-slate-500 dark:text-zinc-400">{{ $chamado->setor?->sigla }}{{ $chamado->ramal ? ' · ramal '.$chamado->ramal : '' }}</p>
                        <p class="truncate text-sm text-slate-500 dark:text-zinc-400">{{ $chamado->solicitante?->email }}</p>
                    </div>
                </div>
                @if ($chamado->setor)
                    <p class="mt-2 text-xs text-slate-500 dark:text-zinc-400">{{ $chamado->setor->nome }}</p>
                @endif
                <p class="mt-3 text-sm text-slate-600 dark:text-zinc-400">
                    {{ $anteriores ? $anteriores.($anteriores === 1 ? ' outro chamado' : ' outros chamados').' desta pessoa' : 'Primeiro chamado desta pessoa' }}
                </p>
            </section>

            @if ($parecidos->isNotEmpty() || $artigos->isNotEmpty())
                <section class="rounded-2xl border border-blue-200 bg-blue-50/60 p-5 dark:border-blue-900/60 dark:bg-blue-950/20">
                    <h2 class="font-semibold text-blue-800 dark:text-blue-300">Atendimentos parecidos</h2>
                    <p class="text-sm text-blue-800/80 dark:text-blue-300/80">O que a equipe já fez em problemas iguais · só a TI vê</p>

                    @foreach ($parecidos as $p)
                        <article wire:key="parecido-{{ $p->id }}" class="mt-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-grafite-800 dark:bg-grafite-900">
                            <p class="text-xs text-slate-500 dark:text-zinc-400">
                                <a href="{{ route('painel.chamado', $p) }}" class="hover:underline">#{{ $p->numero }}</a>{{ $p->atendente ? ' · '.$p->atendente->nome : '' }} · {{ ($p->resolvido_em ?? $p->updated_at)->format('d/m') }}
                            </p>
                            <h3 class="mt-1 font-semibold leading-snug">{{ $p->assunto }}</h3>
                            <p class="mt-1 text-sm"><strong class="text-emerald-700 dark:text-emerald-400">Solução:</strong> {{ Str::limit($p->solucao, 220) }}</p>
                            @unless ($fechado)
                                <button type="button" wire:click="usarComoNota({{ $p->id }})" class="mt-3 rounded-lg border border-blue-200 px-3 py-1.5 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-900/60 dark:text-blue-300 dark:hover:bg-blue-950/40">Usar como nota</button>
                            @endunless
                        </article>
                    @endforeach
                    @if ($parecidos->isEmpty())
                        <p class="mt-3 text-sm text-slate-500 dark:text-zinc-400">Nenhum atendimento resolvido parecido ainda.</p>
                    @endif

                    @if ($artigos->isNotEmpty())
                        <h3 class="mt-5 border-t border-blue-200 pt-3 text-sm font-semibold text-blue-800 dark:border-blue-900/60 dark:text-blue-300">Artigos da base</h3>
                        @foreach ($artigos as $artigo)
                            <details wire:key="artigo-{{ $artigo->id }}" class="mt-2 text-sm">
                                <summary class="cursor-pointer text-blue-700 underline dark:text-blue-400">
                                    {{ $artigo->titulo }}
                                    <span class="ml-1 rounded px-1.5 py-0.5 text-xs font-semibold no-underline {{ $artigo->visibilidade === \App\Enums\VisibilidadeArtigo::Interno ? 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' }}">{{ $artigo->visibilidade->rotulo() }}</span>
                                </summary>
                                <div class="artigo mt-2 rounded-lg bg-white p-3 text-slate-700 dark:bg-grafite-900 dark:text-zinc-300">{!! $artigo->conteudoHtml() !!}</div>
                            </details>
                        @endforeach
                    @endif
                </section>
            @endif
        </aside>
    </div>
</div>
