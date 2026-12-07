<div>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex shrink-0 gap-1 overflow-x-auto rounded-xl bg-slate-200/60 p-1 dark:bg-grafite-900" role="tablist" aria-label="Filtrar chamados">
            @foreach (\App\Livewire\Portal\MeusChamados::FILTROS as $chave => $rotulo)
                <button type="button" role="tab" wire:click="$set('filtro', '{{ $chave }}')" aria-selected="{{ $filtro === $chave ? 'true' : 'false' }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold whitespace-nowrap {{ $filtro === $chave ? 'bg-white shadow-sm dark:bg-grafite-800' : 'text-slate-700 hover:bg-white/60 dark:text-zinc-300 dark:hover:bg-grafite-850' }}">
                    {{ $rotulo }}
                </button>
            @endforeach
        </div>
        <label class="relative flex-1">
            <span class="sr-only">Buscar por assunto ou número</span>
            <svg class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-slate-400" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" wire:model.live.debounce.400ms="busca" placeholder="Buscar por assunto ou número"
                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pr-4 pl-11 placeholder:text-slate-400 dark:border-grafite-800 dark:bg-grafite-900 dark:placeholder:text-zinc-500">
        </label>
    </div>

    {{-- 8 por página, com rolagem dentro da lista --}}
    <div class="mt-5 max-h-[max(20rem,calc(100vh-18rem))] space-y-3 overflow-y-auto pr-1">
        @forelse ($chamados as $chamado)
            <a wire:key="chamado-{{ $chamado->id }}" href="{{ route('portal.chamado', $chamado) }}"
                class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white px-5 py-4 hover:border-slate-300 hover:shadow-sm dark:border-grafite-800 dark:bg-grafite-900 dark:hover:border-zinc-700">
                <div class="min-w-0 flex-1">
                    <p class="text-sm text-slate-500 dark:text-zinc-400">#{{ $chamado->numero }} · {{ $chamado->tipoChamado?->nome }} · aberto em {{ $chamado->created_at->format('d/m') }}</p>
                    <h2 class="mt-0.5 truncate text-[17px] font-semibold">{{ $chamado->assunto }}</h2>
                    <p class="mt-0.5 truncate text-slate-600 dark:text-zinc-400">{{ \App\Livewire\Portal\MeusChamados::resumo($chamado) }}</p>
                </div>
                @include('partials.selo-status', ['status' => $chamado->status, 'portal' => true])
                <svg class="shrink-0 text-slate-400" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 px-6 py-12 text-center dark:border-grafite-800">
                <p class="font-semibold">{{ $busca !== '' || $filtro !== 'todos' ? 'Nenhum chamado encontrado' : 'Nenhum chamado por aqui' }}</p>
                <p class="mt-1 text-slate-500 dark:text-zinc-400">
                    {{ $busca !== '' || $filtro !== 'todos' ? 'Tente outro filtro ou outra busca.' : 'Quando você abrir um chamado, ele aparece aqui com o andamento e as respostas da TI.' }}
                </p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $chamados->links('partials.paginacao', ['scrollTo' => false]) }}</div>
</div>
