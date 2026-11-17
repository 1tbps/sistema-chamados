@extends('layouts.painel', ['titulo' => 'Cadastros pendentes', 'subtitulo' => 'Contas de Gmail pessoal que pediram acesso. Confira se a pessoa trabalha na Subprefeitura antes de aprovar.'])

@section('pagina')
    <livewire:painel.cadastros />
@endsection
