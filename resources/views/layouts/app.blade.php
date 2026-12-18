{{-- Layout das telas internas (portal e, depois, painel da TI). Ver design/telas/*/01-portal-abrir-chamado.png --}}
@extends('layouts.base')

@section('conteudo')
@php
    $user = auth()->user();
    $menu = [
        ['rota' => 'portal', 'rotulo' => 'Abrir chamado', 'ativo' => ['portal']],
        ['rota' => 'portal.chamados', 'rotulo' => 'Meus chamados', 'ativo' => ['portal.chamados', 'portal.chamado']],
        ['rota' => 'portal.base', 'rotulo' => 'Base de conhecimento', 'curto' => 'Ajuda', 'ativo' => ['portal.base', 'portal.artigo']],
    ];
    if ($user->can('equipe-ti')) {
        $menu[] = ['rota' => 'painel', 'rotulo' => 'Painel da TI', 'ativo' => ['painel']];
    }
@endphp
<header class="sticky top-0 z-40 border-b border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-8">
        <a href="{{ route('inicio') }}" class="order-1 flex min-w-0 flex-1 items-center gap-3 md:flex-none">
            @include('partials.logo', ['tamanho' => 'size-10'])
            <span class="min-w-0 leading-tight">
                <span class="block truncate font-display font-semibold">{{ \App\Support\Aparencia::nome() }}</span>
                <span class="block truncate text-xs text-slate-500 dark:text-zinc-400">Suporte de TI</span>
            </span>
        </a>

        {{-- Celular: logo e botões na 1ª linha, menu inteiro na 2ª (rola de lado se faltar espaço). --}}
        <nav class="order-3 -mx-1 flex w-full items-center gap-1 overflow-x-auto md:order-2 md:mx-0 md:w-auto md:gap-2" aria-label="Menu principal">
            @foreach ($menu as $item)
                @php($ativo = request()->routeIs(...$item['ativo']))
                <a href="{{ route($item['rota']) }}" @if ($ativo) aria-current="page" @endif
                    class="shrink-0 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium {{ $ativo ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300' : 'text-slate-700 hover:bg-slate-100 dark:text-zinc-300 dark:hover:bg-grafite-800' }}">
                    @isset($item['curto'])
                        <span class="sm:hidden">{{ $item['curto'] }}</span><span class="max-sm:hidden">{{ $item['rotulo'] }}</span>
                    @else
                        {{ $item['rotulo'] }}
                    @endisset
                </a>
            @endforeach
        </nav>

        <div class="order-2 ml-auto flex items-center gap-1 sm:gap-2 md:order-3 md:ml-0">
            <livewire:sininho />
            <button type="button" data-alternar-tema data-salvar-tema="{{ route('tema') }}" title="Alternar tema claro/escuro"
                class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-grafite-800 dark:bg-grafite-850 dark:text-zinc-300 dark:hover:bg-grafite-800">
                <svg class="dark:hidden" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                <svg class="hidden dark:block" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <span class="max-sm:sr-only"><span class="dark:hidden">Escuro</span><span class="hidden dark:inline">Claro</span></span>
            </button>
            @include('partials.escolher-cor', ['classeBotao' => 'rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-grafite-800 dark:bg-grafite-850 dark:text-zinc-300 dark:hover:bg-grafite-800'])

            <details class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-slate-100 dark:hover:bg-grafite-800">
                    @if ($user->foto_url)
                        <img src="{{ $user->foto_url }}" alt="" class="size-8 rounded-full" referrerpolicy="no-referrer">
                    @else
                        <span class="flex size-8 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-300">{{ $user->iniciais() }}</span>
                    @endif
                    <span class="hidden text-sm font-medium md:inline">{{ $user->nome }}</span>
                </summary>
                <div class="absolute right-0 z-20 mt-2 w-56 max-sm:fixed max-sm:inset-x-4 max-sm:top-20 max-sm:mt-0 max-sm:w-auto max-sm:max-w-none rounded-xl border border-slate-200 bg-white p-2 shadow-lg dark:border-grafite-800 dark:bg-grafite-850">
                    <div class="px-3 py-2 text-sm">
                        <div class="font-semibold">{{ $user->nome }}</div>
                        <div class="truncate text-slate-500 dark:text-zinc-400">{{ $user->email }}</div>
                        <div class="text-slate-500 dark:text-zinc-400">{{ $user->perfil->rotulo() }}</div>
                    </div>
                    <a href="{{ route('meus-dados') }}" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-grafite-800">Meus dados</a>
                    @if ($user->tipo_conta === \App\Enums\TipoConta::Local)
                        <a href="{{ route('senha') }}" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-grafite-800">Trocar senha</a>
                    @endif
                    <form method="POST" action="{{ route('sair') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-grafite-800">Sair</button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>

<main class="mx-auto max-w-7xl px-4 py-8 sm:px-8 sm:py-10">
    @yield('pagina')
</main>
@endsection
