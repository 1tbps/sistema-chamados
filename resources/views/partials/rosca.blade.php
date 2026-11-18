{{--
    Gráfico de rosca (pizza com o total no meio).
    $fatias: lista de ['rotulo' => ..., 'total' => int, 'cor' => 'var(--serie-1)' ou classes stroke-*,
             'fundo' => classes bg-* para a legenda quando 'cor' são classes]
    $titulo: texto para leitores de tela; $centro: rótulo abaixo do total.
--}}
@php
    $soma = max(1, collect($fatias)->sum('total'));
    $visiveis = collect($fatias)->filter(fn ($f) => $f['total'] > 0)->values();
    $folga = $visiveis->count() > 1 ? 0.8 : 0; // fresta entre as fatias (em % da volta)
    $inicio = 0;
@endphp
{{-- Legenda ao lado quando o cartão é largo; embaixo quando é estreito (container query). --}}
<div class="viz @container">
<div class="flex flex-col items-center gap-5 @sm:flex-row">
    <div class="relative size-36 shrink-0">
        <svg viewBox="0 0 42 42" class="size-full -rotate-90" role="img" aria-label="{{ $titulo }}: {{ collect($fatias)->map(fn ($f) => $f['rotulo'].' '.$f['total'])->implode(', ') }}">
            <circle cx="21" cy="21" r="15.9155" fill="none" stroke-width="6" class="stroke-slate-100 dark:stroke-grafite-800" />
            @foreach ($visiveis as $f)
                @php($tam = $f['total'] * 100 / $soma)
                <circle cx="21" cy="21" r="15.9155" fill="none" stroke-width="6" pathLength="100"
                    @if (str_starts_with($f['cor'], 'var(')) style="stroke: {{ $f['cor'] }}" @else class="{{ $f['cor'] }}" @endif
                    stroke-dasharray="{{ max(0.01, $tam - $folga) }} {{ 100 - max(0.01, $tam - $folga) }}"
                    stroke-dashoffset="{{ -$inicio }}"><title>{{ $f['rotulo'] }}: {{ $f['total'] }} ({{ round($tam) }}%)</title></circle>
                @php($inicio += $tam)
            @endforeach
        </svg>
        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
            <span class="font-display text-3xl font-bold tabular-nums">{{ collect($fatias)->sum('total') }}</span>
            <span class="text-xs text-slate-500 dark:text-zinc-400">{{ $centro }}</span>
        </div>
    </div>
    <ul class="w-full flex-1 space-y-2 text-sm">
        @foreach ($fatias as $f)
            <li class="flex items-center gap-2" title="{{ $f['rotulo'] }}: {{ $f['total'] }}">
                <span class="size-3 shrink-0 rounded-sm {{ $f['fundo'] ?? '' }}" @if (str_starts_with($f['cor'], 'var(')) style="background: {{ $f['cor'] }}" @endif aria-hidden="true"></span>
                <span class="flex-1 truncate">{{ $f['rotulo'] }}</span>
                <span class="font-semibold tabular-nums">{{ $f['total'] }}</span>
                <span class="w-10 text-right text-slate-500 tabular-nums dark:text-zinc-400">{{ round($f['total'] * 100 / $soma) }}%</span>
            </li>
        @endforeach
    </ul>
</div>
</div>
