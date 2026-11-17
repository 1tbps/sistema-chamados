@extends('layouts.painel', ['titulo' => 'Novo chamado', 'subtitulo' => 'Abrir um chamado em nome de alguém (ligação, pedido no corredor). A pessoa é avisada e acompanha pelo portal.'])

@section('pagina')
    <livewire:painel.novo-chamado />
@endsection
