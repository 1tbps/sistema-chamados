{{-- Anexos já enviados ($anexos). Imagens com miniatura; clique abre em nova aba. --}}
@if ($anexos->isNotEmpty())
    <ul class="mt-3 flex flex-wrap gap-2">
        @foreach ($anexos as $anexo)
            <li>
                <a href="{{ route('anexo', $anexo) }}" target="_blank" rel="noopener"
                    class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-950 dark:hover:bg-grafite-850">
                    @if ($anexo->ehImagem())
                        <img src="{{ route('anexo', $anexo) }}" alt="" loading="lazy" class="size-10 rounded object-cover">
                    @else
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.4 11.6-9.2 9.2a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5"/></svg>
                    @endif
                    <span class="max-w-52 truncate">{{ $anexo->nome_original }}</span>
                    <span class="text-xs text-slate-500 dark:text-zinc-400">{{ \App\Support\Anexos::tamanhoLegivel($anexo->tamanho) }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
