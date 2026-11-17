@extends('layouts.app', ['titulo' => $artigo->titulo])

@section('pagina')
    <article class="mx-auto max-w-3xl">
        <nav class="text-sm text-slate-500 dark:text-zinc-400"><a href="{{ route('portal.base') }}" class="underline">Base de conhecimento</a> / {{ $artigo->tipoChamado?->nome ?? 'Geral' }}</nav>
        <h1 class="mt-2 font-display text-3xl font-bold">{{ $artigo->titulo }}</h1>
        <div class="artigo mt-6 rounded-2xl border border-slate-200 bg-white p-6 text-[17px] dark:border-grafite-800 dark:bg-grafite-900">{!! $artigo->conteudoHtml() !!}</div>
        <div class="mt-6 rounded-2xl bg-slate-100 p-5 dark:bg-grafite-900">
            <p class="font-semibold">Não resolveu?</p>
            <p class="mt-1 text-slate-600 dark:text-zinc-400">Abra um chamado e conte o que já tentou. A TI responde por aqui e por e-mail.</p>
            <a href="{{ route('portal') }}" class="mt-3 inline-block rounded-xl bg-blue-700 px-5 py-2.5 font-semibold text-white hover:bg-blue-800">Abrir chamado</a>
        </div>
    </article>
@endsection
