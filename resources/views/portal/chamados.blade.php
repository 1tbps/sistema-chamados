{{-- Meus chamados. Ver design/telas/*/06-meus-chamados.png --}}
@extends('layouts.app', ['titulo' => 'Meus chamados'])

@section('pagina')
    <div class="mx-auto max-w-5xl">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl font-bold sm:text-4xl">Meus chamados</h1>
                <p class="mt-1 text-slate-600 dark:text-zinc-400">Acompanhe o andamento e responda à TI por aqui.</p>
            </div>
            <a href="{{ route('portal') }}" class="flex items-center gap-2 rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Abrir chamado
            </a>
        </div>
        <div class="mt-6">
            <livewire:portal.meus-chamados />
        </div>
    </div>
@endsection
