{{-- Selo colorido do status do chamado. No portal, "Aguardando funcionário" vira "Aguardando você". --}}
@use('App\Enums\StatusChamado', 'S')
@php
    [$classes, $texto] = match ($status) {
        S::Aberto => ['bg-slate-100 text-slate-700 dark:bg-grafite-800 dark:text-zinc-300', $status->rotulo()],
        S::EmAtendimento => ['bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300', $status->rotulo()],
        S::AguardandoFuncionario => ['bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300', ($portal ?? false) ? 'Aguardando você' : $status->rotulo()],
        S::Resolvido => ['bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300', $status->rotulo()],
        S::Fechado => ['bg-slate-100 text-slate-500 dark:bg-grafite-800 dark:text-zinc-400', $status->rotulo()],
    };
@endphp
<span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $classes }}">{{ $texto }}</span>
