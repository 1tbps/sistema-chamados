{{-- Logotipo do sistema (o enviado em Configurações ou o ícone padrão). Parâmetro: $tamanho (classe size-*). --}}
@php($logoUrl = \App\Support\Aparencia::logoUrl())
@if ($logoUrl)
    <img src="{{ $logoUrl }}" alt="" class="{{ $tamanho ?? 'size-10' }} shrink-0 rounded-xl object-contain">
@else
    <span class="flex {{ $tamanho ?? 'size-10' }} shrink-0 items-center justify-center rounded-xl bg-blue-700 text-white" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/></svg>
    </span>
@endif
