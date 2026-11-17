{{-- Painel da TI com indicadores. Ver design/telas/*/02-painel-ti.png --}}
@extends('layouts.painel', ['titulo' => 'Painel', 'subtitulo' => ucfirst(now()->translatedFormat('l, j \\d\\e F'))])

@section('pagina')
    <livewire:painel.dashboard />
@endsection
