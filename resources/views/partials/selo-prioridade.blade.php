{{-- Selo da prioridade do chamado. --}}
@use('App\Enums\Prioridade', 'P')
@php
    $classes = match ($prioridade) {
        P::Urgente => 'bg-orange-700 text-white dark:bg-orange-600',
        P::Alta => 'bg-orange-50 text-orange-800 dark:bg-orange-950/50 dark:text-orange-300',
        P::Normal => 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
        P::Baixa => 'bg-slate-100 text-slate-600 dark:bg-grafite-800 dark:text-zinc-300',
    };
@endphp
<span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $classes }}">{{ $prioridade->rotulo() }}</span>
