@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950';
    $filtros = ['equipe' => 'Equipe da TI', 'todos' => 'Todas as pessoas', 'desativados' => 'Desativados e recusados'];
@endphp
<div class="max-w-5xl space-y-6 2xl:max-w-none">
    @if ($aviso)
        <div role="status" class="rounded-xl border px-4 py-3 text-sm {{ $avisoErro ? 'border-orange-200 bg-orange-50 text-orange-900 dark:border-orange-900/60 dark:bg-orange-950/30 dark:text-orange-200' : 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200' }}">{{ $aviso }}</div>
    @endif

    @if ($senhaGerada)
        <div role="status" class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-4 text-blue-950 dark:border-blue-900/60 dark:bg-blue-950/30 dark:text-blue-100">
            <p class="font-semibold">{{ $senhaGerada['titulo'] }} para {{ $senhaGerada['nome'] }}</p>
            <p class="mt-1 text-sm">Passe estes dados para a pessoa. A senha não será mostrada de novo e precisa ser trocada no primeiro acesso.</p>
            <dl class="mt-3 grid gap-1 text-sm sm:grid-cols-[auto_1fr] sm:gap-x-4">
                <dt class="font-semibold">Endereço</dt><dd>{{ route('login') }}</dd>
                <dt class="font-semibold">Usuário</dt><dd>{{ $senhaGerada['email'] }}</dd>
                <dt class="font-semibold">Senha provisória</dt><dd class="font-mono text-base tracking-wide select-all">{{ $senhaGerada['senha'] }}</dd>
            </dl>
            <button type="button" wire:click="fecharSenha" class="mt-3 rounded-lg border border-blue-300 px-3 py-1.5 text-sm font-semibold hover:bg-blue-100 dark:border-blue-800 dark:hover:bg-blue-900/40">Já anotei</button>
        </div>
    @endif

    {{-- Em telas largas a lista de pessoas ocupa metade da largura e os quadros menores a outra metade --}}
    <div class="grid grid-cols-1 gap-6 2xl:grid-cols-2 2xl:items-start">
        <div class="space-y-6 2xl:order-last">
            <section class="{{ $cartao }} p-6">
                <h2 class="font-display text-xl font-semibold">Criar acesso com usuário e senha</h2>
                <p class="text-slate-600 dark:text-zinc-400">Para quem não usa o Google. O sistema gera uma senha provisória, que a pessoa troca no primeiro acesso. Se ela esquecer, use “Nova senha” na lista de pessoas.</p>
                <form wire:submit="criarAcesso" class="mt-4 grid gap-3 sm:grid-cols-3 2xl:grid-cols-2">
                    <label class="block"><span class="text-sm font-semibold">Nome</span>
                        <input type="text" wire:model="novoNome" maxlength="150" class="{{ $campo }} mt-1 w-full">
                        @error('novoNome') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                    <label class="block"><span class="text-sm font-semibold">E-mail ou usuário (para entrar)</span>
                        <input type="text" wire:model="novoEmail" placeholder="nome@exemplo.sp.gov.br ou jsilva" autocapitalize="none" spellcheck="false" class="{{ $campo }} mt-1 w-full">
                        @error('novoEmail') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                    <label class="block"><span class="text-sm font-semibold">Setor</span>
                        <select wire:model="novoSetor" class="{{ $campo }} mt-1 w-full">
                            <option value="">Escolha</option>
                            @foreach ($setores as $s)<option value="{{ $s->id }}">{{ $s->sigla }} — {{ $s->nome }}</option>@endforeach
                        </select>
                        @error('novoSetor') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                    <div class="sm:col-span-3 2xl:col-span-2"><button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">Criar acesso</button></div>
                </form>
            </section>

            <section class="{{ $cartao }} p-6">
                <h2 class="font-display text-xl font-semibold">Escolha do técnico</h2>
                <label class="mt-3 flex items-start gap-3">
                    <input type="checkbox" wire:model.live="escolhaLigada" class="mt-1 size-5 accent-blue-700">
                    <span><span class="font-semibold">O funcionário pode escolher quem atende ao abrir o chamado</span>
                        <span class="block text-sm text-slate-600 dark:text-zinc-400">O chamado já vai para o técnico escolhido. Se ele não der a primeira resposta no prazo, o chamado volta para a fila geral. Quem está ausente ou marcado como fora da escolha (em Editar) não aparece na lista.</span></span>
                </label>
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

        <section class="{{ $cartao }} p-6">
            <h2 class="font-display text-xl font-semibold">Pessoas e perfis</h2>
            <p class="text-slate-600 dark:text-zinc-400">Para pôr alguém na equipe, busque pelo nome ou usuário (ela precisa ter entrado uma vez) ou escolha “Todas as pessoas”, e mude o perfil. Técnico e coordenador atendem chamados no painel; administrador também mexe nas configurações.</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <select wire:model.live="filtro" class="{{ $campo }}" aria-label="Filtro">
                    @foreach ($filtros as $valor => $rotulo)<option value="{{ $valor }}">{{ $rotulo }}</option>@endforeach
                </select>
                <input type="search" wire:model.live.debounce.400ms="busca" placeholder="Buscar por nome, e-mail ou usuário (em todas as pessoas)" class="{{ $campo }} flex-1">
            </div>

            @if ($editandoId && ($editando = $pessoas->firstWhere('id', $editandoId) ?? \App\Models\User::find($editandoId)))
                @php($ehAd = $editando->tipo_conta === \App\Enums\TipoConta::Ad)
                @php($ehLocal = $editando->tipo_conta === \App\Enums\TipoConta::Local)
                <form wire:submit="salvarEdicao" wire:key="editar-{{ $editandoId }}" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'center' }); $el.querySelector('input:not([disabled]), select')?.focus({ preventScroll: true })" class="mt-4 rounded-xl border border-blue-200 bg-blue-50/50 p-4 dark:border-blue-900/60 dark:bg-blue-950/20">
                    <p class="font-semibold">Editar cadastro de {{ $editando->nome }} <span class="font-normal text-sm text-slate-500 dark:text-zinc-400">· {{ $editando->tipo_conta->rotulo() }}</span></p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="block"><span class="text-sm font-semibold">Nome</span>
                            <input type="text" wire:model="editNome" maxlength="150" @disabled($ehAd) class="{{ $campo }} mt-1 w-full disabled:opacity-70">
                            @if ($ehAd) <span class="mt-1 block text-xs text-slate-500 dark:text-zinc-400">Vem do AD a cada login.</span> @endif
                            @error('editNome') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                        {{-- conta da rede: o e-mail é o próprio login, já mostrado em "Usuário da rede" --}}
                        @unless ($ehAd)
                        <label class="block"><span class="text-sm font-semibold">{{ $ehLocal ? 'E-mail ou usuário (para entrar)' : 'E-mail' }}</span>
                            <input type="text" wire:model="editEmail" @disabled(! $ehLocal) autocapitalize="none" spellcheck="false" class="{{ $campo }} mt-1 w-full disabled:opacity-70">
                            @unless ($ehLocal) <span class="mt-1 block text-xs text-slate-500 dark:text-zinc-400">É a identidade da conta; não muda por aqui.</span> @endunless
                            @error('editEmail') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                        @endunless
                        @if ($ehAd)
                        <label class="block"><span class="text-sm font-semibold">Usuário da rede</span>
                            <input type="text" wire:model="editUsuarioAd" maxlength="255" autocapitalize="none" spellcheck="false" placeholder="d959888" class="{{ $campo }} mt-1 w-full">
                            <span class="mt-1 block text-xs text-slate-500 dark:text-zinc-400">O login da rede. Se a prefeitura trocar o login da pessoa, troque aqui antes de ela entrar, ou o sistema cria outra conta.</span>
                            @error('editUsuarioAd') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                        @endif
                        <label class="block"><span class="text-sm font-semibold">E-mail para avisos</span>
                            <input type="email" wire:model="editEmailAviso" maxlength="255" autocapitalize="none" spellcheck="false" placeholder="nome@smsub.prefeitura.sp.gov.br" class="{{ $campo }} mt-1 w-full">
                            <span class="mt-1 block text-xs text-slate-500 dark:text-zinc-400">Para onde vão as respostas da TI e o aviso de chamado resolvido.{{ $ehAd ? ' O login da rede não recebe e-mails.' : ' Em branco, usa o e-mail acima.' }}</span>
                            @error('editEmailAviso') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                        <label class="block"><span class="text-sm font-semibold">Setor</span>
                            <select wire:model="editSetor" class="{{ $campo }} mt-1 w-full">
                                <option value="">Escolha</option>
                                @if ($editando->setor && ! $setores->contains('id', $editando->setor_id))
                                    <option value="{{ $editando->setor_id }}">{{ $editando->setor->sigla }} (inativo)</option>
                                @endif
                                @foreach ($setores as $s)<option value="{{ $s->id }}">{{ $s->sigla }} — {{ $s->nome }}</option>@endforeach
                            </select>
                            @error('editSetor') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                        <label class="block"><span class="text-sm font-semibold">Ramal</span>
                            <input type="text" wire:model="editRamal" maxlength="20" inputmode="numeric" class="{{ $campo }} mt-1 w-full">
                            @error('editRamal') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror</label>
                    </div>
                    @if ($editando->ehEquipeTi())
                        <div class="mt-4 rounded-xl border border-slate-200 p-3 dark:border-grafite-800">
                            <p class="text-sm font-semibold">Escolha do técnico no portal</p>
                            <label class="mt-2 flex items-center gap-3">
                                <input type="checkbox" wire:model="editApareceNaEscolha" class="size-5 accent-blue-700">
                                <span>Aparece na lista para o funcionário escolher</span>
                            </label>
                            <div class="mt-2 flex flex-wrap items-center gap-3">
                                <label class="flex items-center gap-3">
                                    <input type="checkbox" wire:model.live="editAusente" class="size-5 accent-blue-700">
                                    <span>Ausente (férias, folga, curso)</span>
                                </label>
                                @if ($editAusente)
                                    <label class="flex items-center gap-2 text-sm">volta em
                                        <input type="date" wire:model="editAusenteAte" min="{{ today()->toDateString() }}" class="{{ $campo }}" aria-label="Data de volta"></label>
                                    <span class="text-xs text-slate-500 dark:text-zinc-400">opcional; depois desse dia a ausência termina sozinha</span>
                                @endif
                            </div>
                            @error('editAusenteAte') <span class="mt-1 block text-sm text-red-700 dark:text-red-400">{{ $message }}</span> @enderror
                        </div>
                    @endif
                    <div class="mt-3 flex gap-2">
                        <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800">Salvar</button>
                        <button type="button" wire:click="cancelarEdicao" class="rounded-xl border border-slate-300 px-4 py-2 font-semibold hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Cancelar</button>
                    </div>
                </form>
            @endif

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[44rem] text-left 2xl:min-w-0 text-[15px]">
                    <thead class="text-sm text-slate-500 dark:text-zinc-400"><tr class="border-b border-slate-200 dark:border-grafite-800">
                        <th class="py-2 font-medium">Pessoa</th><th class="py-2 font-medium">Setor</th><th class="py-2 font-medium">Perfil</th><th class="py-2 font-medium">Situação</th><th></th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-grafite-800">
                        @forelse ($pessoas as $p)
                            @php($souEu = $p->id === auth()->id())
                            <tr wire:key="pessoa-{{ $p->id }}">
                                <td class="py-3 pr-3"><p class="font-semibold">{{ $p->nome }}{{ $souEu ? ' (você)' : '' }}</p><p class="text-sm break-all text-slate-500 dark:text-zinc-400">{{ $p->email }} · {{ $p->tipo_conta->rotulo() }}</p>@if ($p->emailParaAvisos())<p class="text-sm text-slate-500 dark:text-zinc-400">Avisos: {{ $p->emailParaAvisos() }}</p>@else<p class="text-sm text-amber-700 dark:text-amber-400">Sem e-mail para avisos</p>@endif</td>
                                <td class="py-3 pr-3 text-sm">{{ $p->setor?->sigla ?? '—' }}</td>
                                <td class="py-3 pr-3">
                                    <select wire:change="mudarPerfil({{ $p->id }}, $event.target.value)" @disabled($souEu) aria-label="Perfil de {{ $p->nome }}"
                                        class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm dark:border-grafite-800 dark:bg-grafite-950">
                                        @foreach (\App\Enums\Perfil::cases() as $perfil)
                                            <option value="{{ $perfil->value }}" @selected($p->perfil === $perfil)>{{ $perfil->rotulo() }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-3 pr-3 text-sm">{{ $p->situacao->rotulo() }}
                                    @if ($p->ehEquipeTi() && $p->estaAusente())
                                        <span class="mt-1 block text-amber-700 dark:text-amber-400">Ausente{{ $p->ausente_ate ? ' até '.$p->ausente_ate->format('d/m') : '' }}</span>
                                    @elseif ($p->ehEquipeTi() && ! $p->aparece_na_escolha)
                                        <span class="mt-1 block text-slate-500 dark:text-zinc-400">Fora da escolha</span>
                                    @endif
                                </td>
                                <td class="space-x-1 space-y-1 py-3 text-right whitespace-nowrap 2xl:whitespace-normal">
                                    <button type="button" wire:click="editar({{ $p->id }})"
                                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Editar</button>
                                    @if (! $souEu && $p->tipo_conta === \App\Enums\TipoConta::Local && $p->situacao === \App\Enums\SituacaoCadastro::Ativo)
                                        <button type="button" wire:click="novaSenha({{ $p->id }})" wire:confirm="Gerar uma nova senha para {{ $p->nome }}? A senha atual deixa de valer."
                                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Nova senha</button>
                                    @endif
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
            <div class="mt-4">{{ $pessoas->links('partials.paginacao', ['scrollTo' => false]) }}</div>
        </section>
    </div>
</div>
