{{-- Layout do painel da TI (barra lateral). Ver design/telas/*/08-fila-de-chamados.png --}}
@extends('layouts.base')

@use('App\Enums\StatusChamado')
@section('conteudo')
@php
    $user = auth()->user();
    $abertos = [StatusChamado::Aberto, StatusChamado::EmAtendimento, StatusChamado::AguardandoFuncionario];
    $totalFila = \App\Models\Chamado::whereIn('status', $abertos)->count();
    $totalMeus = \App\Models\Chamado::whereIn('status', $abertos)->where('atendente_id', $user->id)->count();
    $totalPendentes = \App\Models\User::where('situacao', \App\Enums\SituacaoCadastro::Pendente)->whereNotNull('setor_id')->count();
    $item = fn (bool $ativo) => 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] '
        .($ativo ? 'bg-blue-700 font-semibold text-white' : 'text-slate-200 hover:bg-white/10');
    $naFilaRota = request()->routeIs('painel.fila');
    $nosTodos = $naFilaRota && request()->query('situacao') === 'todos' && request()->query('aba') !== 'meus';
    $nosMeus = request()->routeIs('painel.meus') || ($naFilaRota && request()->query('aba') === 'meus');
    $naFila = $naFilaRota && ! $nosMeus && ! $nosTodos;
@endphp
<div class="lg:flex lg:min-h-screen">
    {{-- No celular o menu fica fechado atrás do botão "Menu" (antes era uma faixa que rolava de lado e escondia os itens)
         e a barra fica fixa no topo ao rolar a página. --}}
    <aside x-data="{ menu: false }" x-on:keydown.escape.window="menu = false" class="sticky top-0 z-40 flex flex-col bg-marinho print:hidden text-white max-lg:shadow-md lg:top-0 lg:h-screen lg:w-60 lg:shrink-0 dark:border-r dark:border-grafite-800 dark:bg-marinho-escuro">
        <div class="flex items-center justify-between gap-3 px-4 py-3 lg:px-5 lg:py-5">
            <a href="{{ route('painel') }}" class="flex min-w-0 items-center gap-3">
                @include('partials.logo', ['tamanho' => 'size-10'])
                <span class="min-w-0 leading-tight">
                    <span class="block truncate font-display font-semibold">{{ \App\Support\Aparencia::nome() }}</span>
                    <span class="block text-xs text-slate-300">Painel da TI</span>
                </span>
            </a>
            <button type="button" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" aria-controls="menu-painel"
                class="flex shrink-0 items-center gap-2 rounded-xl border border-white/15 px-3 py-2 text-sm font-semibold hover:bg-white/10 lg:hidden">
                <svg x-show="! menu" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="menu" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                <span>Menu</span>
                @if ($totalFila) <span class="rounded-full bg-orange-500 px-2 py-0.5 text-xs font-bold text-white">{{ $totalFila }}</span> @endif
            </button>
        </div>

        <nav id="menu-painel" x-bind:class="{ 'max-lg:hidden': ! menu }" class="flex flex-col gap-1 px-3 pb-3 max-lg:hidden max-lg:max-h-[calc(100dvh-4.5rem)] max-lg:overflow-y-auto lg:flex-1 lg:overflow-y-auto" aria-label="Menu do painel">
            <p class="hidden px-3 pt-2 pb-1 text-xs font-semibold tracking-wider text-slate-400 uppercase lg:block">Atendimento</p>
            <a href="{{ route('painel') }}" class="{{ $item(request()->routeIs('painel')) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
                <span>Painel</span>
            </a>
            <a href="{{ route('painel.fila') }}" class="{{ $item($naFila) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/></svg>
                <span class="flex-1">Fila de chamados</span>
                @if ($totalFila) <span class="rounded-full bg-orange-500 px-2 py-0.5 text-xs font-bold text-white">{{ $totalFila }}</span> @endif
            </a>
            <a href="{{ route('painel.meus') }}" class="{{ $item($nosMeus) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                <span class="flex-1">Meus atendimentos</span>
                @if ($totalMeus) <span class="text-xs text-slate-300">{{ $totalMeus }}</span> @endif
            </a>
            <a href="{{ route('painel.fila', ['situacao' => 'todos']) }}" class="{{ $item($nosTodos) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                <span class="flex-1">Todos os chamados</span>
            </a>
            <a href="{{ route('painel.cadastros') }}" class="{{ $item(request()->routeIs('painel.cadastros')) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/></svg>
                <span class="flex-1">Cadastros pendentes</span>
                @if ($totalPendentes) <span class="rounded-full bg-orange-500 px-2 py-0.5 text-xs font-bold text-white">{{ $totalPendentes }}</span> @endif
            </a>
            <p class="hidden px-3 pt-4 pb-1 text-xs font-semibold tracking-wider text-slate-400 uppercase lg:block">Conhecimento</p>
            <a href="{{ route('painel.base') }}" class="{{ $item(request()->routeIs('painel.base')) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg>
                <span>Base de conhecimento</span>
            </a>
            <a href="{{ route('painel.respostas') }}" class="{{ $item(request()->routeIs('painel.respostas')) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Respostas prontas</span>
            </a>
            <p class="hidden px-3 pt-4 pb-1 text-xs font-semibold tracking-wider text-slate-400 uppercase lg:block">Gestão</p>
            <a href="{{ route('painel.relatorios') }}" class="{{ $item(request()->routeIs('painel.relatorios')) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18M8 17v-5M13 17V8M18 17v-9"/></svg>
                <span>Relatórios</span>
            </a>
            @can('administrar')
                <a href="{{ route('painel.configuracoes') }}" class="{{ $item(request()->routeIs('painel.configuracoes*')) }} shrink-0">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
                    <span>Configurações</span>
                </a>
            @endcan
            <p class="hidden px-3 pt-4 pb-1 text-xs font-semibold tracking-wider text-slate-400 uppercase lg:block">Portal</p>
            <a href="{{ route('portal') }}" class="{{ $item(false) }} shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span>Abrir chamado</span>
            </a>
        </nav>

        <div class="hidden border-t border-white/10 px-4 py-4 lg:block">
            <div class="flex items-center gap-3">
                @if ($user->foto_url)
                    <img src="{{ $user->foto_url }}" alt="" class="size-9 shrink-0 rounded-full" referrerpolicy="no-referrer">
                @else
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-bold">{{ $user->iniciais() }}</span>
                @endif
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold" title="{{ $user->nome }}">{{ Str::before(trim($user->nome), ' ') }}</p>
                    <p class="truncate text-xs text-slate-300">{{ $user->perfil->rotulo() }} · TI</p>
                </div>
            </div>
            {{-- Ações da conta numa linha própria, para não espremer o nome. --}}
            <div class="mt-2 flex flex-wrap items-center gap-1 pl-10 text-xs">
                <a href="{{ route('meus-dados') }}" class="rounded-lg px-2 py-1 text-slate-300 hover:bg-white/10 hover:text-white">Meus dados</a>
                @if ($user->tipo_conta === \App\Enums\TipoConta::Local)
                    <a href="{{ route('senha') }}" class="rounded-lg px-2 py-1 text-slate-300 hover:bg-white/10 hover:text-white">Senha</a>
                @endif
                <form method="POST" action="{{ route('sair') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-2 py-1 text-slate-300 hover:bg-white/10 hover:text-white">Sair</button>
                </form>
            </div>
        </div>
    </aside>

    <main class="min-w-0 flex-1 px-4 py-6 sm:px-8 sm:py-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                @unless ($semTitulo ?? false)
                    <h1 class="font-display text-3xl font-bold">{{ $titulo ?? 'Painel' }}</h1>
                    @isset($subtitulo) <p class="mt-1 text-slate-600 dark:text-zinc-400">{{ $subtitulo }}</p> @endisset
                @endunless
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <livewire:sininho />
                <button type="button" data-alternar-tema data-salvar-tema="{{ route('tema') }}"
                    title="Alternar tema claro/escuro" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 sm:px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:text-zinc-200 dark:hover:bg-grafite-800">
                    <svg class="dark:hidden" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    <svg class="hidden dark:block" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    <span class="max-sm:sr-only"><span class="dark:hidden">Escuro</span><span class="hidden dark:inline">Claro</span></span>
                </button>
                @include('partials.escolher-cor', ['classeBotao' => 'rounded-xl border border-slate-200 bg-white px-3 py-2.5 sm:px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:text-zinc-200 dark:hover:bg-grafite-800'])
                {{-- No celular o rodapé do menu lateral não aparece: a conta fica num menu aqui. --}}
                <details class="relative lg:hidden">
                    <summary aria-label="Minha conta" title="{{ $user->nome }}"
                        class="flex cursor-pointer list-none items-center rounded-xl border border-slate-200 bg-white p-1.5 dark:border-grafite-800 dark:bg-grafite-850 [&::-webkit-details-marker]:hidden">
                        @if ($user->foto_url)
                            <img src="{{ $user->foto_url }}" alt="" class="size-8 rounded-full" referrerpolicy="no-referrer">
                        @else
                            <span class="flex size-8 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-300">{{ $user->iniciais() }}</span>
                        @endif
                    </summary>
                    <div class="absolute right-0 z-30 mt-2 w-52 max-sm:fixed max-sm:inset-x-4 max-sm:top-20 max-sm:mt-0 max-sm:w-auto max-sm:max-w-none rounded-xl border border-slate-200 bg-white p-2 shadow-lg dark:border-grafite-800 dark:bg-grafite-850">
                        <p class="truncate px-3 py-2 text-sm font-semibold">{{ Str::before(trim($user->nome), ' ') }}</p>
                        <a href="{{ route('meus-dados') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-grafite-800">Meus dados</a>
                        @if ($user->tipo_conta === \App\Enums\TipoConta::Local)
                            <a href="{{ route('senha') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-grafite-800">Trocar senha</a>
                        @endif
                        <form method="POST" action="{{ route('sair') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-grafite-800">Sair</button>
                        </form>
                    </div>
                </details>
            </div>
        </div>
        <div class="mt-6">
            @yield('pagina')
        </div>
    </main>
</div>
@endsection
