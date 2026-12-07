{{-- Paginação dos componentes Livewire: "Mostrando X a Y de Z", página atual e números.
     Uso: {{ $lista->links('partials.paginacao', ['scrollTo' => false]) }} --}}
@php
    $pagina = $paginator->getPageName();
    $botao = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-sm font-medium transition';
    $normal = 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:text-zinc-200 dark:hover:bg-grafite-800';
    $desativado = 'cursor-default border-slate-200 bg-white text-slate-300 dark:border-grafite-800 dark:bg-grafite-900 dark:text-zinc-600';
    $atual = 'cursor-default border-marinho bg-marinho text-white dark:border-blue-500 dark:bg-blue-600';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Paginação" class="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500 dark:text-zinc-400">
            <p>
                Mostrando <span class="font-medium text-slate-700 dark:text-zinc-200">{{ $paginator->firstItem() }}</span>
                a <span class="font-medium text-slate-700 dark:text-zinc-200">{{ $paginator->lastItem() }}</span>
                de <span class="font-medium text-slate-700 dark:text-zinc-200">{{ $paginator->total() }}</span>
                · Página <span class="font-medium text-slate-700 dark:text-zinc-200">{{ $paginator->currentPage() }}</span>
                de <span class="font-medium text-slate-700 dark:text-zinc-200">{{ $paginator->lastPage() }}</span>
            </p>

            <div class="flex flex-wrap items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="{{ $botao }} {{ $desativado }}" aria-disabled="true" aria-label="Página anterior">‹</span>
                @else
                    <button type="button" wire:click="previousPage('{{ $pagina }}')" wire:loading.attr="disabled"
                        class="{{ $botao }} {{ $normal }}" aria-label="Página anterior">‹</button>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-1 text-slate-400 dark:text-zinc-500" aria-hidden="true">…</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <span wire:key="paginador-{{ $pagina }}-{{ $page }}">
                                @if ($page == $paginator->currentPage())
                                    <span class="{{ $botao }} {{ $atual }}" aria-current="page">{{ $page }}</span>
                                @else
                                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pagina }}')"
                                        class="{{ $botao }} {{ $normal }}" aria-label="Ir para a página {{ $page }}">{{ $page }}</button>
                                @endif
                            </span>
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $pagina }}')" wire:loading.attr="disabled"
                        class="{{ $botao }} {{ $normal }}" aria-label="Próxima página">›</button>
                @else
                    <span class="{{ $botao }} {{ $desativado }}" aria-disabled="true" aria-label="Próxima página">›</span>
                @endif
            </div>
        </nav>
    @endif
</div>
