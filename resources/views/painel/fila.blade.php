{{-- Fila de chamados da TI. Ver design/telas/*/08-fila-de-chamados.png --}}
@extends('layouts.painel', ['titulo' => 'Fila de chamados', 'subtitulo' => 'Todos os chamados abertos da TI'])

@section('pagina')
    <livewire:painel.fila />
@endsection
