{{-- Configurações. Ver design/telas/*/04-configuracoes-aparencia.png --}}
@extends('layouts.painel', ['titulo' => 'Configurações', 'subtitulo' => 'Tudo o que muda a cara e o funcionamento do sistema, sem mexer no código.'])

@section('pagina')
    <nav class="mb-6 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-grafite-800" aria-label="Seções de configuração">
        <a href="{{ route('painel.configuracoes') }}" aria-current="page" class="border-b-2 border-blue-700 px-3 py-2.5 font-semibold whitespace-nowrap text-blue-700 dark:text-blue-300">Aparência</a>
    </nav>
    <livewire:painel.configuracoes.aparencia />
@endsection
