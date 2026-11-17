@extends('layouts.entrada', ['titulo' => 'Entrar'])

@section('formulario')
    @php($ramalTi = \App\Models\Configuracao::valor('contato.ramal_ti'))
    @php($ad = app(\App\Support\ActiveDirectory::class)->ativo())
    {{-- O Google só aparece se estiver configurado (GOOGLE_CLIENT_ID no .env). --}}
    @php($google = filled(config('services.google.client_id')))

    <h2 class="font-display text-3xl font-bold">Entrar</h2>
    <p class="mt-3 text-slate-600 dark:text-zinc-400">
        @if ($ad)
            Use o seu usuário e a senha da rede (os mesmos do Windows){{ $google ? ', a sua conta Google' : '' }} ou o acesso que a TI passou para você.
        @elseif ($google)
            Use a sua conta Google (a corporativa ou o seu Gmail pessoal) ou o usuário e a senha que a TI passou para você.
        @else
            Use o usuário e a senha que a TI passou para você.
        @endif
    </p>

    @if (session('erro'))
        <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300">
            {{ session('erro') }}
        </div>
    @endif

    @if ($google)
    <a href="{{ route('login.google') }}"
        class="mt-6 flex w-full items-center justify-center gap-3 rounded-xl bg-blue-700 px-5 py-4 text-lg font-semibold text-white shadow-sm hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
        Entrar com Google
    </a>

    <div class="mt-6 flex items-center gap-3 text-sm text-slate-500 dark:text-zinc-400" aria-hidden="true">
        <span class="h-px flex-1 bg-slate-200 dark:bg-grafite-800"></span>{{ $ad ? 'ou com usuário da rede e senha' : 'ou com usuário e senha' }}<span class="h-px flex-1 bg-slate-200 dark:bg-grafite-800"></span>
    </div>
    @endif

    <form method="POST" action="{{ route('login.senha') }}" class="{{ $google ? 'mt-4' : 'mt-6' }} space-y-3">
        @csrf
        <label class="block">
            <span class="text-sm font-semibold">{{ $ad ? 'Usuário da rede ou e-mail' : 'E-mail' }}</span>
            <input type="{{ $ad ? 'text' : 'email' }}" name="email" value="{{ old('email') }}" required autocomplete="username" autocapitalize="none" spellcheck="false"
                @if ($ad) placeholder="ex.: d123456" @endif
                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
            @error('email') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm font-semibold">Senha</span>
            <input type="password" name="senha" required autocomplete="current-password"
                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
            @error('senha') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
        </label>
        @if ($google)
            <button type="submit" class="w-full rounded-xl border border-slate-300 bg-white px-5 py-3 font-semibold hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-900 dark:hover:bg-grafite-800">Entrar com senha</button>
        @else
            <button type="submit" class="w-full rounded-xl bg-blue-700 px-5 py-4 text-lg font-semibold text-white shadow-sm hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Entrar</button>
        @endif
    </form>

    <div class="mt-5 space-y-3 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600 dark:border-grafite-800 dark:bg-grafite-900 dark:text-zinc-400">
        @if ($google)
            <p><strong class="font-semibold text-slate-900 dark:text-zinc-100">Conta Google corporativa:</strong> entra direto.</p>
            <p><strong class="font-semibold text-slate-900 dark:text-zinc-100">Gmail pessoal:</strong> no primeiro acesso, a TI confirma quem você é antes de liberar.</p>
        @endif
        @if ($ad)
            <p><strong class="font-semibold text-slate-900 dark:text-zinc-100">Usuário da rede:</strong> o mesmo login e senha do computador do trabalho.</p>
        @endif
        <p><strong class="font-semibold text-slate-900 dark:text-zinc-100">Acesso da TI:</strong> a TI cria o acesso e passa uma senha provisória, que você troca no primeiro acesso. Esqueceu? A TI gera uma nova.</p>
    </div>

    <p class="mt-6 text-sm text-slate-600 dark:text-zinc-400">
        <strong class="font-semibold text-slate-900 dark:text-zinc-100">Não consegue entrar?</strong>
        Fale com a TI{{ $ramalTi ? ' no ramal '.$ramalTi : '' }}.
    </p>
    <p class="mt-2 text-xs"><a href="{{ route('emergencia') }}" class="text-slate-500 underline hover:text-slate-700 dark:text-zinc-500 dark:hover:text-zinc-300">Acesso de emergência da TI</a></p>
@endsection
