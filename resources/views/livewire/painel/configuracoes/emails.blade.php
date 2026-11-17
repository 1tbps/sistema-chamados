@php
    $cartao = 'rounded-2xl border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900';
    $campo = 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 dark:border-grafite-800 dark:bg-grafite-950';
    $erro = 'mt-1 block text-sm text-red-700 dark:text-red-400';
@endphp
<form wire:submit="salvar" class="max-w-3xl space-y-6">
    @if ($resultado)
        <div role="status" class="rounded-xl border px-4 py-3 text-sm {{ $resultadoErro ? 'border-red-200 bg-red-50 text-red-900 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-200' : 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200' }}">{{ $resultado }}</div>
    @endif

    <section class="{{ $cartao }} space-y-5 p-6">
        <div>
            <h2 class="font-display text-xl font-semibold">Conta que envia os e-mails</h2>
            <p class="text-slate-600 dark:text-zinc-400">Os avisos ao funcionário (resposta da TI, chamado resolvido, acesso liberado) saem por esta conta. Use uma conta da TI, não pessoal.</p>
        </div>

        <label class="flex items-center gap-3">
            <input type="checkbox" wire:model="ligado" class="size-5 accent-blue-700">
            <span><span class="font-semibold">Enviar e-mails de verdade</span>
                <span class="block text-sm text-slate-500 dark:text-zinc-400">Desligado, nada sai: os e-mails ficam só no log do sistema.</span></span>
        </label>

        <div>
            <p class="text-sm font-semibold">Preencher para</p>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach (\App\Livewire\Painel\Configuracoes\Emails::PROVEDORES as $chave => [$rotulo])
                    <button type="button" wire:click="usarProvedor('{{ $chave }}')" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">{{ $rotulo }}</button>
                @endforeach
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-[1fr_7rem_9rem]">
            <label><span class="text-sm font-semibold">Servidor (SMTP)</span><input type="text" wire:model="host" placeholder="smtp.gmail.com" class="{{ $campo }}">@error('host')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
            <label><span class="text-sm font-semibold">Porta</span><input type="number" wire:model="porta" class="{{ $campo }}">@error('porta')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
            <label><span class="text-sm font-semibold">Criptografia</span>
                <select wire:model="criptografia" class="{{ $campo }}"><option value="tls">TLS (587)</option><option value="ssl">SSL (465)</option><option value="nenhuma">Nenhuma</option></select></label>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <label><span class="text-sm font-semibold">Usuário</span><input type="text" wire:model="usuario" autocomplete="off" placeholder="ti@exemplo.sp.gov.br" class="{{ $campo }}"></label>
            <label><span class="text-sm font-semibold">Senha {{ $temSenha ? '(já salva; deixe em branco para manter)' : '' }}</span>
                <input type="password" wire:model="senha" autocomplete="new-password" class="{{ $campo }}"></label>
        </div>
        <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600 dark:bg-grafite-950 dark:text-zinc-400">
            <strong>Gmail ou Google Workspace:</strong> ligue a verificação em duas etapas na conta e crie uma <strong>senha de app</strong> (Conta Google › Segurança › Senhas de app). Use essa senha aqui, não a senha normal. A senha fica guardada criptografada.
        </p>
        <div class="grid gap-4 sm:grid-cols-2">
            <label><span class="text-sm font-semibold">E-mail de envio (remetente)</span><input type="email" wire:model="deEmail" class="{{ $campo }}">@error('deEmail')<span class="{{ $erro }}">{{ $message }}</span>@enderror</label>
            <label><span class="text-sm font-semibold">Nome do remetente</span><input type="text" wire:model="deNome" class="{{ $campo }}"></label>
        </div>
    </section>

    <div class="flex flex-wrap justify-end gap-3">
        <button type="button" wire:click="testar" wire:loading.attr="disabled" class="rounded-xl border border-slate-300 bg-white px-5 py-3 font-medium hover:bg-slate-50 disabled:opacity-60 dark:border-grafite-800 dark:bg-grafite-850 dark:hover:bg-grafite-800">
            <span wire:loading.remove wire:target="testar">Salvar e enviar e-mail de teste</span><span wire:loading wire:target="testar">Enviando…</span>
        </button>
        <button type="submit" class="rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800">Salvar</button>
    </div>
</form>
