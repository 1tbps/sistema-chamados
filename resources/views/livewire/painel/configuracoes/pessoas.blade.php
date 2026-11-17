@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950';
    $filtros = ['equipe' => 'Equipe da TI', 'todos' => 'Todas as pessoas', 'desativados' => 'Desativados e recusados'];
@endphp
<div class="max-w-5xl space-y-6">
    @if ($aviso)
        <div role="status" class="rounded-xl border px-4 py-3 text-sm {{ $avisoErro ? 'border-orange-200 bg-orange-50 text-orange-900 dark:border-orange-900/60 dark:bg-orange-950/30 dark:text-orange-200' : 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200' }}">{{ $aviso }}</div>
    @endif

    <section class="{{ $cartao }} p-6">
        <h2 class="font-display text-xl font-semibold">Pessoas e perfis</h2>
        <p class="text-slate-600 dark:text-zinc-400">Para pôr alguém na equipe, encontre a pessoa (ela precisa ter entrado uma vez) e mude o perfil. Técnico e coordenador atendem chamados no painel; administrador também mexe nas configurações.</p>
        <div class="mt-4 flex flex-col gap-3 sm:flex-row">
            <select wire:model.live="filtro" class="{{ $campo }}" aria-label="Filtro">
                @foreach ($filtros as $valor => $rotulo)<option value="{{ $valor }}">{{ $rotulo }}</option>@endforeach
            </select>
            <input type="search" wire:model.live.debounce.400ms="busca" placeholder="Buscar por nome ou e-mail" class="{{ $campo }} flex-1">
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[44rem] text-left text-[15px]">
                <thead class="text-sm text-slate-500 dark:text-zinc-400"><tr class="border-b border-slate-200 dark:border-grafite-800">
                    <th class="py-2 font-medium">Pessoa</th><th class="py-2 font-medium">Setor</th><th class="py-2 font-medium">Perfil</th><th class="py-2 font-medium">Situação</th><th></th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-grafite-800">
                    @forelse ($pessoas as $p)
                        @php($souEu = $p->id === auth()->id())
                        <tr wire:key="pessoa-{{ $p->id }}">
                            <td class="py-3 pr-3"><p class="font-semibold">{{ $p->nome }}{{ $souEu ? ' (você)' : '' }}</p><p class="text-sm text-slate-500 dark:text-zinc-400">{{ $p->email }} · {{ $p->tipo_conta->rotulo() }}</p></td>
                            <td class="py-3 pr-3 text-sm">{{ $p->setor?->sigla ?? '—' }}</td>
                            <td class="py-3 pr-3">
                                <select wire:change="mudarPerfil({{ $p->id }}, $event.target.value)" @disabled($souEu) aria-label="Perfil de {{ $p->nome }}"
                                    class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm dark:border-grafite-800 dark:bg-grafite-950">
                                    @foreach (\App\Enums\Perfil::cases() as $perfil)
                                        <option value="{{ $perfil->value }}" @selected($p->perfil === $perfil)>{{ $perfil->rotulo() }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-3 pr-3 text-sm">{{ $p->situacao->rotulo() }}</td>
                            <td class="py-3 text-right">
                                @unless ($souEu || $p->situacao === \App\Enums\SituacaoCadastro::Pendente)
                                    <button type="button" wire:click="alternarAtivo({{ $p->id }})"
                                        @if ($p->situacao !== \App\Enums\SituacaoCadastro::Desativado) wire:confirm="Desativar o acesso de {{ $p->nome }}?" @endif
                                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">
                                        {{ $p->situacao === \App\Enums\SituacaoCadastro::Desativado ? 'Reativar' : 'Desativar' }}
                                    </button>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-500 dark:text-zinc-400">Ninguém encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $pessoas->links() }}</div>
    </section>

    <section class="{{ $cartao }} p-6">
        <h2 class="font-display text-xl font-semibold">Login</h2>
        <h3 class="mt-4 font-semibold">Domínios corporativos</h3>
        <p class="text-sm text-slate-600 dark:text-zinc-400">Contas Google com e-mail desses domínios entram direto. As demais (Gmail pessoal) ficam pendentes até a TI aprovar.</p>
        <ul class="mt-3 flex flex-wrap gap-2">
            @forelse ($dominios as $d)
                <li class="flex items-center gap-2 rounded-full bg-slate-100 py-1 pr-1 pl-3 text-sm dark:bg-grafite-800">
                    {{ $d }}
                    <button type="button" wire:click="removerDominio('{{ $d }}')" wire:confirm="Remover {{ $d }}? Contas novas desse domínio passarão a precisar de aprovação."
                        class="rounded-full px-2 py-0.5 hover:bg-slate-200 dark:hover:bg-grafite-850" aria-label="Remover {{ $d }}">×</button>
                </li>
            @empty
                <li class="text-sm text-orange-700 dark:text-orange-400">Nenhum: toda conta nova precisa de aprovação.</li>
            @endforelse
        </ul>
        <form wire:submit="adicionarDominio" class="mt-3 flex flex-wrap gap-2">
            <input type="text" wire:model="novoDominio" placeholder="dominio.sp.gov.br" class="{{ $campo }} flex-1" aria-label="Novo domínio">
            <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Adicionar domínio</button>
        </form>
        @error('novoDominio') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror

        <h3 class="mt-6 font-semibold">Ramal da TI</h3>
        <p class="text-sm text-slate-600 dark:text-zinc-400">Aparece na tela de login: “Não consegue entrar? Fale com a TI no ramal …”.</p>
        <form wire:submit="salvarRamal" class="mt-3 flex flex-wrap gap-2">
            <input type="text" wire:model="ramalTi" maxlength="40" placeholder="Ex.: 2050" class="{{ $campo }}" aria-label="Ramal da TI">
            <button type="submit" class="rounded-xl border border-slate-300 px-4 py-2.5 font-semibold hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Salvar ramal</button>
        </form>
    </section>
</div>
