<div class="relative" x-data="{ aberto: false }" @click.outside="aberto = false" @keydown.escape.window="aberto = false" wire:poll.15s>
    <button type="button" @click="aberto = ! aberto" :aria-expanded="aberto"
        class="relative flex size-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-grafite-800 dark:bg-grafite-850 dark:text-zinc-200 dark:hover:bg-grafite-800"
        aria-label="Avisos{{ $naoLidos ? ' ('.$naoLidos.' não lidos)' : '' }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
        @if ($naoLidos)
            <span class="absolute -top-1.5 -right-1.5 flex min-w-5 items-center justify-center rounded-full bg-orange-500 px-1 text-[11px] font-bold text-white">{{ $naoLidos > 9 ? '9+' : $naoLidos }}</span>
        @endif
    </button>

    <div x-show="aberto" x-cloak x-transition.opacity
        class="absolute right-0 z-30 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] max-sm:fixed max-sm:inset-x-4 max-sm:top-20 max-sm:mt-0 max-sm:w-auto max-sm:max-w-none overflow-hidden rounded-xl border border-slate-200 bg-white text-slate-900 shadow-xl dark:border-grafite-800 dark:bg-grafite-850 dark:text-zinc-100">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-grafite-800">
            <span class="flex items-center gap-2">
                <span class="font-semibold">Avisos</span>
                {{-- Som dos alertas: preferência deste navegador (resources/js/alertas.js) --}}
                <button type="button" x-data="{ som: (() => { try { return localStorage.getItem('avisos-som') !== 'nao' } catch (e) { return true } })() }"
                    @click="som = ! som; window.alertas?.ligarSom(som)"
                    :aria-pressed="som" :title="som ? 'Som dos avisos ligado (clique para desligar)' : 'Som dos avisos desligado (clique para ligar)'"
                    class="flex size-7 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:text-zinc-400 dark:hover:bg-grafite-800">
                    <svg x-show="som" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M19 5a10 10 0 0 1 0 14"/></svg>
                    <svg x-show="! som" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="m22 9-6 6"/><path d="m16 9 6 6"/></svg>
                    <span class="sr-only" x-text="som ? 'Desligar som dos avisos' : 'Ligar som dos avisos'"></span>
                </button>
            </span>
            @if ($naoLidos)
                <button type="button" wire:click="marcarTodas" class="text-sm text-blue-700 hover:underline dark:text-blue-400">Marcar todos como lidos</button>
            @endif
        </div>
        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto dark:divide-grafite-800">
            @forelse ($avisos as $aviso)
                <li wire:key="aviso-{{ $aviso->id }}">
                    <a href="{{ route('avisos.abrir', $aviso->id) }}" class="block px-4 py-3 hover:bg-slate-50 dark:hover:bg-grafite-800 {{ $aviso->read_at ? '' : 'bg-blue-50/60 dark:bg-blue-950/20' }}">
                        <span class="flex items-start gap-2">
                            @unless ($aviso->read_at) <span class="mt-1.5 size-2 shrink-0 rounded-full bg-blue-700" aria-label="não lido"></span> @endunless
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold">{{ $aviso->data['titulo'] ?? 'Aviso' }}</span>
                                <span class="block text-sm text-slate-600 dark:text-zinc-400">{{ $aviso->data['texto'] ?? '' }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-zinc-500">{{ \App\Support\Datas::relativa($aviso->created_at) }}</span>
                            </span>
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-slate-500 dark:text-zinc-400">Nenhum aviso por enquanto.</li>
            @endforelse
        </ul>
        {{-- Notificações no celular (Web Push) neste aparelho: resources/js/push.js --}}
        <div x-data="pushCelular" wire:ignore class="border-t border-slate-200 px-4 py-2.5 text-sm dark:border-grafite-800">
            <div class="flex items-center justify-between gap-2">
                <span class="text-slate-600 dark:text-zinc-300">Notificações neste aparelho</span>
                <button type="button" x-show="estado === 'desligado'" x-cloak x-on:click="ativar" x-bind:disabled="ocupado"
                    class="rounded-lg bg-blue-700 px-3 py-1 font-semibold text-white hover:bg-blue-800 disabled:opacity-60">Ativar</button>
                <button type="button" x-show="estado === 'ligado'" x-cloak x-on:click="desativar" x-bind:disabled="ocupado"
                    class="rounded-lg border border-slate-200 px-3 py-1 font-semibold hover:bg-slate-50 disabled:opacity-60 dark:border-grafite-800 dark:hover:bg-grafite-800">Desativar</button>
            </div>
            <p x-show="estado === 'carregando'" class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Verificando este aparelho…</p>
            <p x-show="estado === 'sem-https'" x-cloak class="mt-1 text-xs text-orange-700 dark:text-orange-400">Só funciona pelo endereço seguro: abra <a class="font-semibold underline" x-bind:href="'https://' + location.host + '/inicio'" x-text="'https://' + location.host"></a> (no iPhone, instale o app a partir dele).</p>
            <p x-show="estado === 'sem-app'" x-cloak class="mt-1 text-xs text-orange-700 dark:text-orange-400">O app não conseguiu se ligar neste aparelho. Confira se o certificado da TI está instalado e confiável e recarregue a página.</p>
            <p x-show="estado === 'ligado' && ! mensagem" x-cloak class="mt-1 text-xs text-emerald-700 dark:text-emerald-400">Ativadas: os avisos chegam aqui mesmo com o app fechado.</p>
            <p x-show="estado === 'instalar'" x-cloak class="mt-1 text-xs text-slate-500 dark:text-zinc-400">No iPhone, primeiro instale o app: Compartilhar → Adicionar à Tela de Início, e abra por ele.</p>
            <p x-show="estado === 'bloqueado'" x-cloak class="mt-1 text-xs text-orange-700 dark:text-orange-400">Bloqueadas neste navegador. Libere em Configurações do site → Notificações.</p>
            <p x-show="estado === 'sem-suporte'" x-cloak class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Este navegador não recebe notificações (precisa de HTTPS e de um navegador atual).</p>
            <p x-show="mensagem" x-cloak x-text="mensagem" class="mt-1 text-xs text-slate-600 dark:text-zinc-300"></p>
        </div>
        @if (auth()->user()->perfil === \App\Enums\Perfil::Administrador)
            {{-- Simulação para conferir sininho, toast, som e título (só administradores) --}}
            <div class="flex items-center justify-between gap-2 border-t border-slate-200 px-4 py-2.5 text-sm dark:border-grafite-800">
                <span class="text-slate-500 dark:text-zinc-400">Testar alerta:</span>
                <span class="flex gap-2">
                    <button type="button" wire:click="testarAlerta" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold hover:bg-slate-50 dark:border-grafite-800 dark:hover:bg-grafite-800">Comum</button>
                    <button type="button" wire:click="testarAlerta(true)" class="rounded-lg border border-orange-300 px-2.5 py-1 font-semibold text-orange-800 hover:bg-orange-50 dark:border-orange-900 dark:text-orange-300 dark:hover:bg-orange-950/40">Urgente</button>
                </span>
            </div>
        @endif
    </div>
</div>
