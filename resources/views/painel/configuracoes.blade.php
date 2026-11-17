{{-- Configurações. Ver design/telas/*/04-configuracoes-aparencia.png --}}
@extends('layouts.painel', ['titulo' => 'Configurações', 'subtitulo' => 'Tudo o que muda a cara e o funcionamento do sistema, sem mexer no código.'])

@section('pagina')
    @include('partials.abas-configuracoes')
    <livewire:painel.configuracoes.aparencia />
@endsection
