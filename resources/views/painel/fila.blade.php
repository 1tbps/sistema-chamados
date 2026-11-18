{{-- Fila de chamados da TI. Ver design/telas/*/08-fila-de-chamados.png --}}
@extends('layouts.painel', ['titulo' => 'Fila de chamados', 'subtitulo' => 'Chamados da TI: em aberto, resolvidos e fechados'])

@section('pagina')
    <div class="-mt-2 mb-5 flex justify-end">
        <a href="{{ route('painel.novo') }}" class="flex items-center gap-2 rounded-xl bg-blue-700 px-5 py-2.5 font-semibold text-white hover:bg-blue-800">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Novo chamado
        </a>
    </div>
    <livewire:painel.fila />
@endsection
