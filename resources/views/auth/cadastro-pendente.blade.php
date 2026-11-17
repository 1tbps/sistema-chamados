@extends('layouts.entrada', ['titulo' => 'Cadastro aguardando aprovação'])

@section('formulario')
    <div class="flex size-14 items-center justify-center rounded-xl bg-orange-50 text-orange-800 dark:bg-orange-950/40 dark:text-orange-300" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
    </div>

    <h2 class="mt-6 font-display text-3xl leading-tight font-bold">Cadastro aguardando aprovação</h2>
    <p class="mt-3 text-slate-600 dark:text-zinc-400">
        Recebemos o seu pedido. A TI vai confirmar os seus dados e liberar o acesso. Você recebe um e-mail assim que estiver liberado.
    </p>

    @php
        $pedido = $user->created_at;
        $quando = $pedido->isToday() ? 'hoje, '.$pedido->format('H:i') : $pedido->format('d/m/Y, H:i');
    @endphp
    <dl class="mt-6 grid grid-cols-[7rem_1fr] gap-x-4 gap-y-2 rounded-xl border border-slate-200 bg-white p-4 text-sm dark:border-grafite-800 dark:bg-grafite-900">
        <dt class="text-slate-500 dark:text-zinc-400">Conta</dt><dd class="break-all">{{ $user->email }}</dd>
        <dt class="text-slate-500 dark:text-zinc-400">Nome</dt><dd>{{ $user->nome }}</dd>
        <dt class="text-slate-500 dark:text-zinc-400">Setor</dt><dd>{{ $user->setor?->sigla }}{{ $user->ramal ? ' · ramal '.$user->ramal : '' }}</dd>
        <dt class="text-slate-500 dark:text-zinc-400">Pedido em</dt><dd>{{ $quando }}</dd>
    </dl>

    <form method="POST" action="{{ route('sair') }}" class="mt-5">
        @csrf
        <button type="submit" class="rounded-xl border border-slate-300 bg-white px-5 py-3 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:hover:bg-grafite-800">Sair e usar outra conta</button>
    </form>
@endsection
