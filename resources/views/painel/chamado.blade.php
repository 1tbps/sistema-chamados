{{-- Atendimento do chamado. Ver design/telas/*/03-atendimento-do-chamado.png --}}
@extends('layouts.painel', ['titulo' => '#'.$chamado->numero, 'semTitulo' => true])

@section('pagina')
    <livewire:painel.atendimento-chamado :chamado="$chamado" />
@endsection
