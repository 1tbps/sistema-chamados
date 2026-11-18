{{-- Layout das telas de entrada (login, primeiro acesso, cadastro pendente). Ver design/telas/*/05-login.png --}}
@extends('layouts.base')

@section('conteudo')
<div class="flex min-h-screen flex-col lg:flex-row">
    {{-- Lado esquerdo: apresentação --}}
    <aside class="relative isolate flex flex-col justify-between gap-10 overflow-hidden bg-marinho px-6 py-8 text-white sm:px-14 sm:py-14 lg:w-1/2 dark:border-r dark:border-grafite-800 dark:bg-marinho-escuro">
        {{-- Marca d'água: imagem enviada em Configurações › Aparência ou o desenho padrão. --}}
        <div class="pointer-events-none absolute -right-24 -bottom-24 -z-10 hidden w-[75%] max-w-2xl lg:block" aria-hidden="true">
            @if ($marcaUrl = \App\Support\Aparencia::marcaDaguaUrl())
                <img src="{{ $marcaUrl }}" alt="" class="aspect-square w-full object-contain opacity-[0.09] grayscale brightness-200">
            @else
                @include('partials.marca-dagua-padrao', ['classe' => 'w-full -rotate-12 text-white/[0.06]'])
            @endif
        </div>

        <div class="flex items-center gap-3">
            @include('partials.logo', ['tamanho' => 'size-12'])
            <span class="font-display text-2xl font-semibold">{{ \App\Support\Aparencia::nome() }}</span>
        </div>

        <div class="hidden max-w-[30rem] lg:block">
            <h1 class="font-display text-4xl leading-tight font-bold">Problema no computador, na impressora ou na rede?</h1>
            <p class="mt-6 text-lg text-slate-300">Abra um chamado e acompanhe o atendimento da TI em um só lugar.</p>
            <ul class="mt-8 space-y-4 text-slate-100">
                @foreach (['Soluções conhecidas aparecem enquanto você digita', 'Veja quem está atendendo e o prazo previsto', 'Todo o histórico dos seus chamados guardado'] as $item)
                    <li class="flex items-center gap-3">
                        <span class="flex size-6 items-center justify-center rounded-full bg-white/10" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
                        </span>
                        {{ $item }}
                    </li>
                @endforeach
            </ul>
        </div>

        <p class="hidden text-sm text-slate-400 lg:block">Setor de TI</p>
    </aside>

    {{-- Lado direito: formulário --}}
    <main class="relative flex flex-1 items-center justify-center px-4 py-16 sm:px-8">
        <button type="button" data-alternar-tema
            class="absolute top-6 right-6 flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:text-zinc-200 dark:hover:bg-grafite-800">
            <svg class="dark:hidden" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            <svg class="hidden dark:block" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            <span class="dark:hidden">Escuro</span><span class="hidden dark:inline">Claro</span>
        </button>

        <div class="w-full max-w-md">
            @if (session('erro') && ! request()->routeIs('login'))
                <p role="alert" class="mb-4 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-900 dark:border-orange-900/60 dark:bg-orange-950/30 dark:text-orange-200">{{ session('erro') }}</p>
            @endif
            @yield('formulario')

            <p class="mt-8 text-sm text-slate-500 dark:text-zinc-400">Acesso restrito a pessoas autorizadas.</p>
            <p class="mt-4 text-xs text-slate-500 dark:text-zinc-500">© 2026 Fernando José Ardezzoni · 1tbps.com.br</p>
        </div>
    </main>
</div>
@endsection
