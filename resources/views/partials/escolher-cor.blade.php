@php
    // Cor só desta pessoa (salva na conta). "Padrão" volta à cor definida pela TI.
    $corConta = auth()->user()?->cor;
    $corAtual = \App\Support\Aparencia::corDe(auth()->user());
@endphp
<details class="relative">
    <summary title="Escolher a cor" aria-label="Escolher a cor"
        class="{{ $classeBotao }} flex cursor-pointer list-none items-center gap-2 [&::-webkit-details-marker]:hidden">
        <span class="size-4 rounded-full ring-1 ring-black/10 dark:ring-white/20" style="background: {{ $corAtual }}" aria-hidden="true"></span>
        <span class="max-sm:sr-only">Cor</span>
    </summary>
    <form method="POST" action="{{ route('cor') }}"
        class="absolute right-0 z-30 mt-2 w-56 max-sm:fixed max-sm:inset-x-4 max-sm:top-20 max-sm:mt-0 max-sm:w-auto max-sm:max-w-none rounded-xl border border-slate-200 bg-white p-3 shadow-lg dark:border-grafite-800 dark:bg-grafite-900">
        @csrf
        <p class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Cor da sua tela</p>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach (\App\Support\Aparencia::CORES as $hex => $rotulo)
                @php($escolhida = $corConta === $hex)
                <button type="submit" name="cor" value="{{ $hex }}" title="{{ $rotulo }}" aria-label="{{ $rotulo }}" aria-pressed="{{ $escolhida ? 'true' : 'false' }}"
                    class="size-8 rounded-full border-2 {{ $escolhida ? 'border-slate-900 dark:border-white' : 'border-white dark:border-grafite-900' }} ring-2"
                    style="background: {{ $hex }}; --tw-ring-color: {{ $hex }}"></button>
            @endforeach
        </div>
        <button type="submit" name="cor" value="padrao" aria-pressed="{{ $corConta ? 'false' : 'true' }}"
            class="mt-3 w-full rounded-lg px-2 py-1.5 text-left text-sm {{ $corConta ? 'text-slate-700 hover:bg-slate-100 dark:text-zinc-300 dark:hover:bg-grafite-800' : 'bg-slate-100 font-semibold dark:bg-grafite-800' }}">
            Padrão do sistema ({{ \App\Support\Aparencia::CORES[\App\Support\Aparencia::cor()] ?? '' }})
        </button>
    </form>
</details>
