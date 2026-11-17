@use('App\Enums\StatusChamado')
@use('App\Support\Datas')
@php
    $eu = auth()->user();
    $status = $chamado->status;
    $emAtendimento = in_array($status, [StatusChamado::EmAtendimento, StatusChamado::AguardandoFuncionario], true);
    $concluido = in_array($status, [StatusChamado::Resolvido, StatusChamado::Fechado], true);
    $etapas = [
        ['titulo' => 'Chamado aberto', 'legenda' => Datas::curta($chamado->created_at), 'feita' => true],
        ['titulo' => $status === StatusChamado::AguardandoFuncionario ? 'Aguardando você' : 'Em atendimento',
         'legenda' => $chamado->atribuido_em ? 'desde '.Datas::hora($chamado->atribuido_em) : 'aguardando um técnico',
         'feita' => $emAtendimento || $concluido, 'atual' => $emAtendimento],
        ['titulo' => $status === StatusChamado::Fechado ? 'Encerrado' : 'Resolvido',
         'legenda' => $concluido ? Datas::curta($chamado->resolvido_em ?? $chamado->fechado_em) : ($chamado->solucao_ate ? 'previsão: até '.Datas::hora($chamado->solucao_ate) : ''),
         'feita' => $concluido, 'atual' => $concluido],
    ];
    $avatar = function ($pessoa, $ti = false) {
        $cor = $ti ? 'bg-blue-700 text-white' : 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300';
        return $pessoa?->foto_url
            ? '<img src="'.e($pessoa->foto_url).'" alt="" class="size-10 shrink-0 rounded-full" referrerpolicy="no-referrer">'
            : '<span class="flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-bold '.$cor.'">'.e($pessoa?->iniciais() ?? '?').'</span>';
    };
@endphp
<div wire:poll.30s.visible>
    <nav class="text-sm text-slate-500 dark:text-zinc-400" aria-label="Caminho">
        <a href="{{ route('portal.chamados') }}" class="underline hover:text-slate-800 dark:hover:text-zinc-200">Meus chamados</a> / #{{ $chamado->numero }}
    </nav>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="font-display text-2xl font-bold sm:text-3xl">{{ $chamado->assunto }}</h1>
        @include('partials.selo-status', ['status' => $status, 'portal' => true])
    </div>

    @if ($chamado->mescladoEm)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">
            @if ($chamado->mescladoEm->solicitante_id === auth()->id())
                Este chamado foi juntado ao <a class="font-semibold underline" href="{{ route('portal.chamado', $chamado->mescladoEm) }}">#{{ $chamado->mescladoEm->numero }}</a>, que trata do mesmo problema. Acompanhe por lá.
            @else
                A TI está tratando este problema junto com outro chamado igual (#{{ $chamado->mescladoEm->numero }}). Você recebe um aviso quando for resolvido.
            @endif
        </div>
    @endif

    {{-- Etapas --}}
    <ol class="mt-5 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center dark:border-grafite-800 dark:bg-grafite-900">
        @foreach ($etapas as $i => $etapa)
            @php
                $bolinha = match (true) {
                    ($etapa['atual'] ?? false) => 'bg-blue-700 text-white',
                    $etapa['feita'] => 'bg-emerald-700 text-white',
                    default => 'bg-slate-100 text-slate-500 dark:bg-grafite-800 dark:text-zinc-400',
                };
            @endphp
            <li class="flex items-center gap-3 sm:flex-1">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-bold {{ $bolinha }}">{{ $i + 1 }}</span>
                <span class="leading-tight">
                    <span class="block font-semibold {{ $etapa['feita'] ? '' : 'text-slate-500 dark:text-zinc-400' }}">{{ $etapa['titulo'] }}</span>
                    <span class="block text-sm text-slate-500 dark:text-zinc-400">{{ $etapa['legenda'] }}</span>
                </span>
                @if (! $loop->last)
                    <span class="hidden h-0.5 flex-1 sm:block {{ $etapas[$i + 1]['feita'] ? 'bg-emerald-700' : 'bg-slate-200 dark:bg-grafite-800' }}" aria-hidden="true"></span>
                @endif
            </li>
        @endforeach
    </ol>

    <div class="mt-5 grid items-start gap-5 lg:grid-cols-[1fr_19rem]">
        {{-- Conversa --}}
        <div class="space-y-4">
            <article class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-5 dark:border-grafite-800 dark:bg-grafite-900">
                {!! $avatar($chamado->solicitante_id === $eu->id ? $eu : null) !!}
                <div class="min-w-0">
                    @if ($chamado->aberto_por_id && $chamado->aberto_por_id !== $chamado->solicitante_id)
                        <p class="text-sm"><strong class="text-base font-semibold">{{ $chamado->abertoPor?->nome }}</strong> <span class="text-slate-500 dark:text-zinc-400">da TI, abriu para você · {{ Datas::curta($chamado->created_at) }}</span></p>
                    @else
                        <p class="text-sm"><strong class="text-base font-semibold">Você</strong> <span class="text-slate-500 dark:text-zinc-400">abriu o chamado · {{ Datas::curta($chamado->created_at) }}</span></p>
                    @endif
                    <p class="mt-1 whitespace-pre-line break-words text-slate-800 dark:text-zinc-200">{{ $chamado->descricao }}</p>
                    @include('partials.lista-anexos', ['anexos' => $chamado->anexos->whereNull('mensagem_id')])
                </div>
            </article>

            @foreach ($linha as $entrada)
                @if ($entrada['tipo'] === 'evento')
                    <p wire:key="e-{{ $entrada['item']->id }}" class="text-center text-sm text-slate-500 dark:text-zinc-400">
                        {{ \App\Livewire\Portal\AcompanharChamado::textoEvento($entrada['item']) }} · {{ Datas::hora($entrada['quando']) }}
                    </p>
                @else
                    @php($m = $entrada['item'])
                    @php($minha = $m->autor_id === $eu->id)
                    <article wire:key="m-{{ $m->id }}" class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-5 dark:border-grafite-800 dark:bg-grafite-900">
                        {!! $avatar($m->autor, ! $minha) !!}
                        <div class="min-w-0">
                            <p class="text-sm"><strong class="text-base font-semibold">{{ $minha ? 'Você' : $m->autor?->nome }}</strong>
                                <span class="text-slate-500 dark:text-zinc-400">{{ $minha ? '' : 'TI · ' }}{{ Datas::hora($m->created_at) }}</span></p>
                            <p class="mt-1 whitespace-pre-line break-words text-slate-800 dark:text-zinc-200">{{ $m->corpo }}</p>
                            @include('partials.lista-anexos', ['anexos' => $m->anexos])
                        </div>
                    </article>
                @endif
            @endforeach

            @if ($status === StatusChamado::Fechado)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-center text-slate-600 dark:border-grafite-800 dark:bg-grafite-900 dark:text-zinc-400">
                    Este chamado está encerrado. Se o problema voltar, <a class="font-semibold text-blue-700 underline dark:text-blue-400" href="{{ route('portal') }}">abra um novo chamado</a>.
                </div>
            @else
                <form wire:submit="responder" class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-grafite-800 dark:bg-grafite-900">
                    <label for="resposta" class="text-sm font-semibold">Responder à TI</label>
                    <textarea id="resposta" wire:model="resposta" rows="4" maxlength="5000" placeholder="Escreva aqui se funcionou ou o que ainda está acontecendo."
                        class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 placeholder:text-slate-400 dark:border-grafite-800 dark:bg-grafite-950 dark:placeholder:text-zinc-500"></textarea>
                    @error('resposta') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                    <div class="mt-3">@include('partials.campo-anexos', ['titulo' => 'Anexar print'])</div>
                    <div class="mt-3 flex justify-end">
                        <button type="submit" wire:loading.attr="disabled" wire:target="responder" class="rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800 disabled:opacity-60">Enviar resposta</button>
                    </div>
                </form>
            @endif
        </div>

        {{-- Lateral --}}
        <aside class="space-y-5">
            @if ($status === StatusChamado::Resolvido)
                <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-900/60 dark:bg-emerald-950/30">
                    <h2 class="font-semibold text-emerald-800 dark:text-emerald-300">A TI marcou como resolvido</h2>
                    <p class="mt-2 text-sm text-emerald-800 dark:text-emerald-300">Funcionou? Confirme para encerrar o chamado.</p>
                    <button type="button" wire:click="encerrar" class="mt-4 w-full rounded-xl bg-emerald-700 px-4 py-3 font-semibold text-white hover:bg-emerald-800">Sim, pode encerrar</button>
                    <button type="button" wire:click="naoResolveu" class="mt-2 w-full rounded-xl border border-emerald-300 bg-white px-4 py-3 font-semibold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-900 dark:bg-grafite-900 dark:text-emerald-300">Não, ainda não resolveu</button>
                </section>
            @elseif ($status !== StatusChamado::Fechado)
                <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-900/60 dark:bg-emerald-950/30">
                    <h2 class="font-semibold text-emerald-800 dark:text-emerald-300">O problema foi resolvido?</h2>
                    <p class="mt-2 text-sm text-emerald-800 dark:text-emerald-300">Se já voltou a funcionar, você mesmo pode encerrar o chamado.</p>
                    <button type="button" wire:click="encerrar" wire:confirm="Encerrar o chamado #{{ $chamado->numero }}?" class="mt-4 w-full rounded-xl bg-emerald-700 px-4 py-3 font-semibold text-white hover:bg-emerald-800">Sim, pode encerrar</button>
                </section>
            @endif

            <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-grafite-800 dark:bg-grafite-900">
                <h2 class="font-semibold">Quem está atendendo</h2>
                @if ($chamado->atendente)
                    <div class="mt-3 flex items-center gap-3">
                        {!! $avatar($chamado->atendente, true) !!}
                        <div class="leading-tight">
                            <p class="font-semibold">{{ $chamado->atendente->nome }}</p>
                            <p class="text-sm text-slate-500 dark:text-zinc-400">Setor de TI{{ $ultimaDoAtendente ? ' · respondeu '.Datas::relativa($ultimaDoAtendente->created_at) : '' }}</p>
                        </div>
                    </div>
                @else
                    <p class="mt-2 text-sm text-slate-600 dark:text-zinc-400">Seu chamado está na fila. Um técnico vai assumir em breve.</p>
                @endif
                @if ($chamado->solucao_ate && ! $concluido)
                    <p class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm dark:border-grafite-800 dark:bg-grafite-950">Previsão de solução: <strong>{{ Datas::curta($chamado->solucao_ate) }}</strong></p>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-grafite-800 dark:bg-grafite-900">
                <h2 class="font-semibold">Detalhes</h2>
                <dl class="mt-3 grid grid-cols-[6.5rem_minmax(0,1fr)] [&>dd]:min-w-0 [&>dd]:[overflow-wrap:anywhere] [&>dt]:[overflow-wrap:anywhere] gap-x-3 gap-y-2 text-sm">
                    <dt class="text-slate-500 dark:text-zinc-400">Número</dt><dd>#{{ $chamado->numero }}</dd>
                    <dt class="text-slate-500 dark:text-zinc-400">Tipo</dt><dd>{{ $chamado->tipoChamado?->nome }}</dd>
                    <dt class="text-slate-500 dark:text-zinc-400">Setor</dt><dd>{{ $chamado->setor?->sigla }}{{ $chamado->ramal ? ' · ramal '.$chamado->ramal : '' }}</dd>
                    @if ($chamado->equipamento)
                        <dt class="text-slate-500 dark:text-zinc-400">Equipamento</dt><dd class="break-words">{{ $chamado->equipamento }}</dd>
                    @endif
                    @foreach ($chamado->valoresCampos as $v)
                        <dt class="text-slate-500 dark:text-zinc-400">{{ $v->campo->rotulo }}</dt><dd class="break-words">{{ $v->campo->formatar($v->valor) }}</dd>
                    @endforeach
                    <dt class="text-slate-500 dark:text-zinc-400">Aberto em</dt><dd>{{ $chamado->created_at->format('d/m, H:i') }}</dd>
                </dl>
            </section>
        </aside>
    </div>
</div>
