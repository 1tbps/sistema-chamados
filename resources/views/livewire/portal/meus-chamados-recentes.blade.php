<section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-grafite-800 dark:bg-grafite-900">
    <div class="flex items-center justify-between gap-2">
        <h2 class="font-display text-lg font-semibold">Meus chamados</h2>
        @if ($chamados->isNotEmpty())
            <a href="{{ route('portal.chamados') }}" class="text-sm text-blue-700 underline dark:text-blue-400">Ver todos</a>
        @endif
    </div>

    @forelse ($chamados as $chamado)
        <a wire:key="recente-{{ $chamado->id }}" href="{{ route('portal.chamado', $chamado) }}" class="mt-3 block rounded-xl border border-slate-200 p-3.5 hover:border-slate-300 hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-850">
            <div class="flex items-center justify-between gap-2">
                <span class="text-sm text-slate-500 dark:text-zinc-400">#{{ $chamado->numero }}</span>
                @include('partials.selo-status', ['status' => $chamado->status, 'portal' => true])
            </div>
            <h3 class="mt-1.5 font-semibold leading-snug">{{ $chamado->assunto }}</h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">{{ \App\Livewire\Portal\MeusChamadosRecentes::legenda($chamado) }}</p>
        </a>
    @empty
        <div class="mt-3 rounded-xl border border-dashed border-slate-300 px-4 py-7 text-center dark:border-grafite-800">
            <span class="mx-auto flex size-12 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/></svg>
            </span>
            <p class="mt-3 font-semibold">Nenhum chamado por aqui</p>
            <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Quando você abrir um chamado, ele aparece nesta lista com o andamento e as respostas da TI.</p>
        </div>
    @endforelse
</section>
