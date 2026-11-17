@extends('layouts.entrada', ['titulo' => 'Trocar senha'])

@section('formulario')
    <h2 class="font-display text-3xl font-bold">{{ $obrigatoria ? 'Crie a sua senha' : 'Trocar senha' }}</h2>
    <p class="mt-3 text-slate-600 dark:text-zinc-400">
        @if ($obrigatoria)
            Você entrou com a senha provisória da TI. Escolha agora uma senha só sua para continuar.
        @else
            Digite a senha atual e escolha uma nova.
        @endif
        Use pelo menos 8 caracteres, com letras e números.
    </p>

    <form method="POST" action="{{ route('senha') }}" class="mt-6 space-y-4">
        @csrf
        <input type="email" name="email" value="{{ auth()->user()->email }}" autocomplete="username" hidden>
        <label class="block">
            <span class="text-sm font-semibold">{{ $obrigatoria ? 'Senha provisória' : 'Senha atual' }}</span>
            <input type="password" name="senha_atual" required autocomplete="current-password"
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
            @error('senha_atual') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm font-semibold">Nova senha</span>
            <input type="password" name="senha" required minlength="8" autocomplete="new-password"
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
            @error('senha') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm font-semibold">Repita a nova senha</span>
            <input type="password" name="senha_confirmation" required minlength="8" autocomplete="new-password"
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
        </label>
        <button type="submit" class="w-full rounded-xl bg-blue-700 px-5 py-3.5 font-semibold text-white hover:bg-blue-800">Salvar senha</button>
    </form>

    @if ($obrigatoria)
        <form method="POST" action="{{ route('sair') }}" class="mt-4">
            @csrf
            <button type="submit" class="text-sm text-slate-600 underline dark:text-zinc-400">Sair</button>
        </form>
    @else
        <p class="mt-4 text-sm"><a href="{{ route('inicio') }}" class="text-slate-600 underline dark:text-zinc-400">Voltar</a></p>
    @endif
@endsection
