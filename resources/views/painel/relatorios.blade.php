{{-- Relatórios. Ver design/telas/*/10-relatorios.png --}}
@extends('layouts.painel', ['titulo' => 'Relatórios', 'subtitulo' => 'Números do atendimento no período escolhido.'])

@section('pagina')
    <livewire:painel.relatorios />
@endsection
