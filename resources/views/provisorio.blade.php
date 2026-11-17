{{-- Tela provisória depois do login. Será substituída pelo portal e pelo painel da TI. --}}
@extends('layouts.base', ['titulo' => $area])

@section('conteudo')
    @php($user = auth()->user())
    <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 sm:px-8 dark:border-grafite-800 dark:bg-grafite-900">
        <span class="font-display font-semibold">{{ config('app.name') }} · {{ $area }}</span>
        <div class="flex items-center gap-3">
            @if ($user->foto_url)
                <img src="{{ $user->foto_url }}" alt="" class="size-9 rounded-full" referrerpolicy="no-referrer">
            @else
                <span class="flex size-9 items-center justify-center rounded-full bg-blue-700 text-sm font-semibold text-white">{{ $user->iniciais() }}</span>
            @endif
            <div class="hidden text-sm leading-tight sm:block">
                <div class="font-semibold">{{ $user->nome }}</div>
                <div class="text-slate-500 dark:text-zinc-400">{{ $user->perfil->rotulo() }}</div>
            </div>
            <form method="POST" action="{{ route('sair') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Sair</button>
            </form>
        </div>
    </header>
    <main class="mx-auto max-w-2xl px-4 py-16 text-center">
        <h1 class="font-display text-2xl font-bold">Olá, {{ Str::before($user->nome, ' ') }}!</h1>
        <p class="mt-3 text-slate-600 dark:text-zinc-400">Você entrou como <strong>{{ $user->perfil->rotulo() }}</strong>. Esta área ({{ $area }}) ainda está em construção.</p>
        @can('equipe-ti')
            <p class="mt-6 text-sm"><a class="text-blue-700 underline dark:text-blue-400" href="{{ route('portal') }}">Portal</a> · <a class="text-blue-700 underline dark:text-blue-400" href="{{ route('painel') }}">Painel da TI</a></p>
        @endcan
    </main>
@endsection
