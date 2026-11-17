@extends('layouts.entrada', ['titulo' => 'Entrar'])

@section('formulario')
    @php($ramalTi = \App\Models\Configuracao::valor('contato.ramal_ti'))

    <h2 class="font-display text-3xl font-bold">Entrar</h2>
    <p class="mt-3 text-slate-600 dark:text-zinc-400">Use a sua conta Google: a corporativa ou o seu Gmail pessoal.</p>

    @if (session('erro'))
        <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300">
            {{ session('erro') }}
        </div>
    @endif

    <a href="{{ route('login.google') }}"
        class="mt-6 flex w-full items-center justify-center gap-3 rounded-xl bg-blue-700 px-5 py-4 text-lg font-semibold text-white shadow-sm hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
        Entrar com Google
    </a>

    <div class="mt-5 space-y-3 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600 dark:border-grafite-800 dark:bg-grafite-900 dark:text-zinc-400">
        <p><strong class="font-semibold text-slate-900 dark:text-zinc-100">Conta corporativa:</strong> entra direto.</p>
        <p><strong class="font-semibold text-slate-900 dark:text-zinc-100">Gmail pessoal:</strong> no primeiro acesso, a TI confirma quem você é antes de liberar.</p>
        <p>Sua senha é digitada só na página do Google. O sistema nunca vê nem guarda a senha.</p>
    </div>

    <p class="mt-6 text-sm text-slate-600 dark:text-zinc-400">
        <strong class="font-semibold text-slate-900 dark:text-zinc-100">Não consegue entrar?</strong>
        Fale com a TI{{ $ramalTi ? ' no ramal '.$ramalTi : '' }}.
    </p>
    <p class="mt-2 text-xs"><a href="{{ route('emergencia') }}" class="text-slate-500 underline hover:text-slate-700 dark:text-zinc-500 dark:hover:text-zinc-300">Acesso de emergência da TI</a></p>
@endsection
