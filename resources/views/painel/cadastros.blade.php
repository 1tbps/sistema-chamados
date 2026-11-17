@extends('layouts.painel', ['titulo' => 'Cadastros pendentes', 'subtitulo' => 'Contas de Gmail pessoal que pediram acesso. Confira se a pessoa trabalha na Subprefeitura antes de aprovar. Administradores podem já liberar como técnico, coordenador ou administrador.'])

@section('pagina')
    <livewire:painel.cadastros />
@endsection
