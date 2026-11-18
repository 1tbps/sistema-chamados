{{-- Meus atendimentos: a fila só com os chamados em que a pessoa é a atendente. --}}
@extends('layouts.painel', ['titulo' => 'Meus atendimentos', 'subtitulo' => 'Chamados que você está atendendo ou já atendeu'])

@section('pagina')
    <div class="-mt-2 mb-5 flex justify-end">
        <a href="{{ route('painel.novo') }}" class="flex items-center gap-2 rounded-xl bg-blue-700 px-5 py-2.5 font-semibold text-white hover:bg-blue-800">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Novo chamado
        </a>
    </div>
    <livewire:painel.fila :so-meus="true" />
@endsection
