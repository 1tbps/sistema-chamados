{{-- Abas da tela Configurações --}}
@php($abas = ['painel.configuracoes' => 'Aparência', 'painel.configuracoes.tipos' => 'Tipos e campos', 'painel.configuracoes.prazos' => 'Prazos (SLA)', 'painel.configuracoes.pessoas' => 'Pessoas e acesso', 'painel.configuracoes.setores' => 'Setores', 'painel.configuracoes.emails' => 'E-mails'])
<nav class="mb-6 flex gap-1 overflow-x-auto overflow-y-hidden border-b border-slate-200 dark:border-grafite-800" aria-label="Seções de configuração">
    @foreach ($abas as $rota => $rotulo)
        @php($ativa = request()->routeIs($rota))
        <a href="{{ route($rota) }}" @if ($ativa) aria-current="page" @endif
            class="-mb-px border-b-2 px-3 py-2.5 whitespace-nowrap {{ $ativa ? 'border-blue-700 font-semibold text-blue-700 dark:text-blue-300' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-zinc-400 dark:hover:text-zinc-100' }}">{{ $rotulo }}</a>
    @endforeach
</nav>
