{{-- Portal: base de conhecimento (artigos públicos publicados) --}}
@extends('layouts.app', ['titulo' => 'Base de conhecimento'])

@section('pagina')
    <div class="mx-auto max-w-3xl">
        <h1 class="font-display text-3xl font-bold sm:text-4xl">Base de conhecimento</h1>
        <p class="mt-1 text-slate-600 dark:text-zinc-400">Soluções para os problemas mais comuns. Se nada resolver, <a href="{{ route('portal') }}" class="text-blue-700 underline dark:text-blue-400">abra um chamado</a>.</p>

        <form method="GET" action="{{ route('portal.base') }}" class="mt-6">
            <label class="sr-only" for="q">Buscar</label>
            <input id="q" type="search" name="q" value="{{ $busca }}" placeholder="Ex.: impressora, senha, internet"
                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
        </form>

        <ul class="mt-5 space-y-3">
            @forelse ($artigos as $a)
                <li>
                    <a href="{{ route('portal.artigo', $a->slug) }}" class="block rounded-2xl border border-slate-200 bg-white p-5 hover:border-slate-300 dark:border-grafite-800 dark:bg-grafite-900 dark:hover:border-zinc-700">
                        <span class="block text-lg font-semibold">{{ $a->titulo }}</span>
                        <span class="mt-1 block text-sm text-slate-500 dark:text-zinc-400">{{ $a->tipoChamado?->nome ?? 'Geral' }}</span>
                    </a>
                </li>
            @empty
                <li class="rounded-2xl border border-dashed border-slate-300 p-8 text-center text-slate-500 dark:border-grafite-800 dark:text-zinc-400">
                    Nenhum artigo encontrado{{ $busca ? ' para “'.$busca.'”' : '' }}.
                </li>
            @endforelse
        </ul>
    </div>
@endsection
