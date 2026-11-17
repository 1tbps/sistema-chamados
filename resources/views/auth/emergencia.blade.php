@extends('layouts.entrada', ['titulo' => 'Acesso de emergência'])

@section('formulario')
    <h2 class="font-display text-3xl font-bold">Acesso de emergência</h2>
    <p class="mt-3 text-slate-600 dark:text-zinc-400">Só para a conta de emergência da TI, quando o login com Google não estiver funcionando.</p>

    @if (session('erro'))
        <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300">{{ session('erro') }}</div>
    @endif

    <form method="POST" action="{{ route('emergencia') }}" class="mt-6 space-y-4">
        @csrf
        <label class="block">
            <span class="text-sm font-semibold">E-mail</span>
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
            @error('email') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm font-semibold">Senha</span>
            <input type="password" name="senha" required autocomplete="current-password"
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
            @error('senha') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
        </label>
        <button type="submit" class="w-full rounded-xl bg-blue-700 px-5 py-3.5 font-semibold text-white hover:bg-blue-800">Entrar</button>
    </form>
    <p class="mt-4 text-sm"><a href="{{ route('login') }}" class="text-slate-600 underline dark:text-zinc-400">Voltar ao login com Google</a></p>
@endsection
