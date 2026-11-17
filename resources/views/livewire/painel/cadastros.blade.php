@php($cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900')
<div class="max-w-5xl space-y-6" wire:poll.60s.visible>
    @if ($aviso)
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200">{{ $aviso }}</div>
    @endif

    <section class="{{ $cartao }}">
        <h2 class="border-b border-slate-200 px-5 py-4 font-display text-lg font-semibold dark:border-grafite-800">Aguardando aprovação ({{ $pendentes->count() }})</h2>
        <ul class="divide-y divide-slate-100 dark:divide-grafite-800">
            @forelse ($pendentes as $p)
                <li wire:key="pendente-{{ $p->id }}" class="p-5">
                    <div class="flex flex-wrap items-center gap-4">
                        @if ($p->foto_url)
                            <img src="{{ $p->foto_url }}" alt="" class="size-11 rounded-full" referrerpolicy="no-referrer">
                        @else
                            <span class="flex size-11 items-center justify-center rounded-full bg-blue-100 font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-300">{{ $p->iniciais() }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $p->nome }}</p>
                            <p class="truncate text-sm text-slate-600 dark:text-zinc-400">{{ $p->email }}</p>
                            <p class="text-sm text-slate-500 dark:text-zinc-400">
                                {{ $p->setor ? $p->setor->sigla.' — '.$p->setor->nome : 'Ainda não informou o setor' }}{{ $p->ramal ? ' · ramal '.$p->ramal : '' }} · pediu {{ \App\Support\Datas::curta($p->created_at) }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @can('administrar')
                                <label class="text-sm text-slate-600 dark:text-zinc-400">
                                    <span class="sr-only">Perfil de {{ $p->nome }}</span>
                                    <select wire:model="perfis.{{ $p->id }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-slate-900 dark:border-grafite-800 dark:bg-grafite-950 dark:text-zinc-100">
                                        @foreach (\App\Enums\Perfil::cases() as $perfil)
                                            <option value="{{ $perfil->value }}">Como {{ mb_strtolower($perfil->rotulo()) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endcan
                            <button type="button" wire:click="aprovar({{ $p->id }})" class="rounded-xl bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">Aprovar</button>
                            <button type="button" wire:click="$set('recusando', {{ $p->id }})" class="rounded-xl border border-slate-300 px-4 py-2.5 font-medium hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Recusar</button>
                        </div>
                    </div>
                    @if ($recusando === $p->id)
                        <form wire:submit="recusar" class="mt-4 flex flex-wrap items-end gap-3 rounded-xl bg-slate-50 p-4 dark:bg-grafite-950">
                            <label class="flex-1">
                                <span class="text-sm font-semibold">Motivo (a pessoa vê ao tentar entrar)</span>
                                <input type="text" wire:model="motivo" maxlength="255" placeholder="Ex.: não identificamos vínculo com a Subprefeitura"
                                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-900">
                                @error('motivo') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
                            </label>
                            <button type="submit" class="rounded-xl bg-red-700 px-4 py-2.5 font-semibold text-white hover:bg-red-800">Recusar cadastro</button>
                            <button type="button" wire:click="$set('recusando', null)" class="rounded-xl border border-slate-300 px-4 py-2.5 dark:border-grafite-800">Cancelar</button>
                        </form>
                    @endif
                </li>
            @empty
                <li class="p-8 text-center text-slate-500 dark:text-zinc-400">Nenhum cadastro aguardando aprovação.</li>
            @endforelse
        </ul>
    </section>

    @if ($recentes->isNotEmpty())
        <section class="{{ $cartao }}">
            <h2 class="border-b border-slate-200 px-5 py-4 font-semibold dark:border-grafite-800">Decididos recentemente</h2>
            <ul class="divide-y divide-slate-100 text-sm dark:divide-grafite-800">
                @foreach ($recentes as $r)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                        <span><strong class="font-semibold">{{ $r->nome }}</strong> <span class="text-slate-500 dark:text-zinc-400">{{ $r->email }}</span></span>
                        <span class="{{ $r->situacao === \App\Enums\SituacaoCadastro::Ativo ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400' }}">
                            {{ $r->situacao === \App\Enums\SituacaoCadastro::Ativo ? 'Aprovado como '.mb_strtolower($r->perfil->rotulo()) : 'Recusado' }} por {{ $r->aprovadoPor?->nome ?? '—' }} · {{ \App\Support\Datas::curta($r->aprovado_em) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
