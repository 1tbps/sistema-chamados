@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-950';
    $previaLogo = $logo && method_exists($logo, 'isPreviewable') && $logo->isPreviewable() ? $logo->temporaryUrl() : $logoAtual;
    $previaMarca = $marcaDagua && method_exists($marcaDagua, 'isPreviewable') && $marcaDagua->isPreviewable() ? $marcaDagua->temporaryUrl() : $marcaDaguaAtual;
@endphp
<div class="grid items-start gap-6 xl:grid-cols-[1fr_24rem]">
    <form wire:submit="salvar" class="space-y-6">
        @if (session('configuracoes-salvas'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200">Alterações salvas. Já valem para todo mundo.</div>
        @endif

        <section class="{{ $cartao }} space-y-6 p-6">
            <h2 class="font-display text-xl font-semibold">Identidade visual</h2>

            <label class="block">
                <span class="text-sm font-semibold">Nome do sistema</span>
                <input type="text" wire:model.live.debounce.300ms="nome" value="{{ $nome }}" maxlength="60" class="{{ $campo }}">
                @error('nome') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
            </label>

            <div>
                <span class="text-sm font-semibold">Logotipo</span>
                <label class="mt-2 flex cursor-pointer items-center gap-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 hover:bg-slate-100 dark:border-grafite-800 dark:bg-grafite-950 dark:hover:bg-grafite-850">
                    @if ($previaLogo)
                        <img src="{{ $previaLogo }}" alt="" class="size-12 rounded-xl object-contain">
                    @else
                        <span class="flex size-12 items-center justify-center rounded-xl bg-blue-700 text-white" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/></svg>
                        </span>
                    @endif
                    <span>
                        <span class="block font-semibold">Trocar logotipo</span>
                        <span class="block text-sm text-slate-500 dark:text-zinc-400">PNG, JPG ou WebP, até 1 MB. Fundo transparente fica melhor.</span>
                    </span>
                    <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
                </label>
                <div wire:loading wire:target="logo" class="mt-1 hidden text-sm text-slate-500">Enviando imagem…</div>
                @error('logo') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
                @if ($logoAtual || $logo)
                    <button type="button" wire:click="$set('removerLogo', true); $set('logo', null)" class="mt-2 text-sm text-slate-600 underline dark:text-zinc-400">Voltar ao ícone padrão</button>
                @endif
            </div>

            <div>
                <span class="text-sm font-semibold">Imagem de marca d'água da tela de login</span>
                <label class="mt-2 flex cursor-pointer items-center gap-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 hover:bg-slate-100 dark:border-grafite-800 dark:bg-grafite-950 dark:hover:bg-grafite-850">
                    <span class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-marinho" aria-hidden="true">
                        @if ($previaMarca)
                            <img src="{{ $previaMarca }}" alt="" class="size-full object-contain opacity-60 grayscale">
                        @else
                            @include('partials.marca-dagua-padrao', ['classe' => 'size-9 text-white/50'])
                        @endif
                    </span>
                    <span>
                        <span class="block font-semibold">{{ $previaMarca ? 'Trocar imagem' : 'Enviar imagem' }}</span>
                        <span class="block text-sm text-slate-500 dark:text-zinc-400">Aparece bem clarinha no lado azul do login (ex.: brasão). PNG, JPG ou WebP, até 2 MB; fundo transparente fica melhor. Sem imagem, usa o desenho padrão.</span>
                    </span>
                    <input type="file" wire:model="marcaDagua" accept="image/png,image/jpeg,image/webp" class="sr-only">
                </label>
                <div wire:loading wire:target="marcaDagua" class="mt-1 hidden text-sm text-slate-500">Enviando imagem…</div>
                @error('marcaDagua') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
                @if ($marcaDaguaAtual || $marcaDagua)
                    <button type="button" wire:click="$set('removerMarcaDagua', true); $set('marcaDagua', null)" class="mt-2 text-sm text-slate-600 underline dark:text-zinc-400">Voltar ao desenho padrão</button>
                @endif
            </div>

            <fieldset>
                <legend class="text-sm font-semibold">Cor principal</legend>
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach (\App\Support\Aparencia::CORES as $hex => $rotulo)
                        <button type="button" wire:click="$set('cor', '{{ $hex }}')" aria-pressed="{{ $cor === $hex ? 'true' : 'false' }}" title="{{ $rotulo }}"
                            class="size-11 rounded-full border-4 {{ $cor === $hex ? 'border-slate-900 dark:border-white' : 'border-white dark:border-grafite-900' }} ring-2 ring-offset-0" style="background: {{ $hex }}; --tw-ring-color: {{ $hex }}">
                            <span class="sr-only">{{ $rotulo }}</span>
                        </button>
                    @endforeach
                </div>
                <p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">Selecionada: {{ \App\Support\Aparencia::CORES[$cor] ?? '' }}. É a cor de quem não escolheu outra pelo botão Cor no topo.</p>
            </fieldset>

            <fieldset>
                <legend class="text-sm font-semibold">Tema padrão</legend>
                <div class="mt-2 flex w-fit gap-1 rounded-xl bg-slate-100 p-1 dark:bg-grafite-950">
                    @foreach (['claro' => 'Claro', 'escuro' => 'Escuro'] as $valor => $rotulo)
                        <button type="button" wire:click="$set('tema', '{{ $valor }}')" aria-pressed="{{ $tema === $valor ? 'true' : 'false' }}"
                            class="rounded-lg px-4 py-2 text-sm font-semibold {{ $tema === $valor ? 'bg-white shadow-sm dark:bg-grafite-800' : 'text-slate-600 dark:text-zinc-400' }}">{{ $rotulo }}</button>
                    @endforeach
                </div>
                <p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">É o tema de quem entra pela primeira vez. Cada pessoa pode trocar pelo botão claro/escuro no topo.</p>
            </fieldset>

            <label class="block">
                <span class="text-sm font-semibold">Mensagem de boas-vindas do portal</span>
                <textarea wire:model.live.debounce.300ms="boasVindas" rows="3" maxlength="300" class="{{ $campo }}">{{ $boasVindas }}</textarea>
                @error('boasVindas') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
            </label>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <button type="button" wire:click="restaurarPadrao" class="rounded-xl border border-slate-300 bg-white px-5 py-3 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:hover:bg-grafite-800">Restaurar padrão</button>
            <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800 disabled:opacity-60">Salvar alterações</button>
        </div>
    </form>

    {{-- Prévia --}}
    <aside class="xl:sticky xl:top-6">
        <p class="mb-2 text-xs font-bold tracking-wider text-slate-500 uppercase dark:text-zinc-400">Prévia ao vivo do portal</p>
        <div class="overflow-hidden rounded-2xl border border-slate-200 shadow-sm {{ $tema === 'escuro' ? 'bg-grafite-950 text-zinc-100 border-grafite-800' : 'bg-slate-100 text-slate-900' }}">
            <div class="flex gap-1.5 px-4 py-2.5 {{ $tema === 'escuro' ? 'bg-grafite-850' : 'bg-slate-200' }}" aria-hidden="true">
                <span class="size-2.5 rounded-full bg-slate-400/60"></span><span class="size-2.5 rounded-full bg-slate-400/60"></span><span class="size-2.5 rounded-full bg-slate-400/60"></span>
            </div>
            <div class="flex items-center gap-3 border-b px-4 py-3 {{ $tema === 'escuro' ? 'border-grafite-800 bg-grafite-900' : 'border-slate-200 bg-white' }}">
                @if ($previaLogo)
                    <img src="{{ $previaLogo }}" alt="" class="size-8 rounded-lg object-contain">
                @else
                    <span class="size-8 rounded-lg" style="background: {{ $cor }}"></span>
                @endif
                <span class="font-display font-semibold">{{ $nome ?: '…' }}</span>
            </div>
            <div class="p-5">
                <p class="font-display text-xl font-bold">Olá! Como podemos ajudar?</p>
                <p class="mt-2 text-sm {{ $tema === 'escuro' ? 'text-zinc-400' : 'text-slate-600' }}">{{ $boasVindas }}</p>
                <div class="mt-4 rounded-xl border p-4 {{ $tema === 'escuro' ? 'border-grafite-800 bg-grafite-900' : 'border-slate-200 bg-white' }}">
                    <p class="text-sm font-semibold">Assunto</p>
                    <div class="mt-2 h-10 rounded-lg border {{ $tema === 'escuro' ? 'border-grafite-800 bg-grafite-950' : 'border-slate-200 bg-slate-50' }}"></div>
                    <div class="mt-3 flex justify-end">
                        <span class="rounded-lg px-4 py-2 text-sm font-semibold text-white" style="background: {{ $cor }}">Enviar chamado</span>
                    </div>
                </div>
            </div>
        </div>
    </aside>
</div>
