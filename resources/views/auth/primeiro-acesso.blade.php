@extends('layouts.entrada', ['titulo' => 'Primeiro acesso'])

@section('formulario')
    @php($user = auth()->user())

    <h2 class="font-display text-3xl font-bold">Primeiro acesso</h2>
    <p class="mt-3 text-slate-600 dark:text-zinc-400">
        Olá, {{ Str::before($user->nome, ' ') }}. Diga onde você trabalha para a TI saber onde atender.
    </p>

    <form method="POST" action="{{ route('primeiro-acesso') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <label for="setor_id" class="block text-sm font-semibold">Setor</label>
            <select id="setor_id" name="setor_id" required
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
                <option value="">Escolha o seu setor</option>
                @foreach ($setores as $setor)
                    <option value="{{ $setor->id }}" @selected(old('setor_id') == $setor->id)>{{ $setor->sigla }} — {{ $setor->nome }}</option>
                @endforeach
            </select>
            @error('setor_id') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            @if ($setores->isEmpty())
                <p class="mt-1 text-sm text-amber-700 dark:text-amber-400">Nenhum setor cadastrado ainda. Fale com a TI.</p>
            @endif
        </div>

        <div>
            <label for="ramal" class="block text-sm font-semibold">Ramal <span class="font-normal text-slate-500 dark:text-zinc-400">(se tiver)</span></label>
            <input id="ramal" name="ramal" value="{{ old('ramal') }}" inputmode="numeric" maxlength="20"
                class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900">
            @error('ramal') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full rounded-xl bg-blue-700 px-5 py-3.5 font-semibold text-white hover:bg-blue-800">Continuar</button>
    </form>

    <form method="POST" action="{{ route('sair') }}" class="mt-4">
        @csrf
        <button type="submit" class="text-sm text-slate-600 underline hover:text-slate-900 dark:text-zinc-400 dark:hover:text-zinc-100">Sair e usar outra conta</button>
    </form>
@endsection
