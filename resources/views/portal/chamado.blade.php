{{-- Acompanhar chamado. Ver design/telas/*/07-acompanhar-chamado.png --}}
@extends('layouts.app', ['titulo' => '#'.$chamado->numero])

@section('pagina')
    <livewire:portal.acompanhar-chamado :chamado="$chamado" />
@endsection
