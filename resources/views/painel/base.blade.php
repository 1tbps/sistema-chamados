{{-- Base de conhecimento (TI). Ver design/telas/*/09-base-de-conhecimento.png --}}
@extends('layouts.painel', ['titulo' => 'Base de conhecimento', 'subtitulo' => 'Soluções que já deram certo, para funcionários e técnicos.'])

@section('pagina')
    <livewire:painel.base-conhecimento />
@endsection
