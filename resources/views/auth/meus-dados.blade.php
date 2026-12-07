@extends('layouts.entrada', ['titulo' => 'Meus dados'])

@section('formulario')
    @php($campo = 'mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 dark:border-grafite-800 dark:bg-grafite-900')
    <h2 class="font-display text-3xl font-bold">Meus dados</h2>
    <p class="mt-3 text-slate-600 dark:text-zinc-400">A TI usa estes dados para saber quem você é e onde atender.</p>

    @if (session('aviso'))
        <p role="status" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200">{{ session('aviso') }}</p>
    @endif

    <dl class="mt-5 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1 text-sm">
        <dt class="text-slate-500 dark:text-zinc-400">Usuário</dt><dd class="[overflow-wrap:anywhere]">{{ $user->email }}</dd>
        <dt class="text-slate-500 dark:text-zinc-400">Conta</dt><dd>{{ $user->tipo_conta->rotulo() }} · {{ $user->perfil->rotulo() }}</dd>
    </dl>

    <form method="POST" action="{{ route('meus-dados') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <label for="nome" class="block text-sm font-semibold">Nome</label>
            @if ($user->tipo_conta === \App\Enums\TipoConta::Ad)
                <input id="nome" value="{{ $user->nome }}" disabled class="{{ $campo }} opacity-70">
                <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Vem do cadastro da rede. Para mudar, fale com a TI.</p>
            @else
                <input id="nome" name="nome" value="{{ old('nome', $user->nome) }}" required maxlength="150" autocomplete="name" class="{{ $campo }}">
                @error('nome') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            @endif
        </div>

        <div>
            <label for="setor_id" class="block text-sm font-semibold">Setor</label>
            <select id="setor_id" name="setor_id" required class="{{ $campo }}">
                @if ($user->setor && ! $setores->contains('id', $user->setor_id))
                    <option value="{{ $user->setor_id }}" selected>{{ $user->setor->sigla }} — {{ $user->setor->nome }}</option>
                @endif
                @foreach ($setores as $setor)
                    <option value="{{ $setor->id }}" @selected(old('setor_id', $user->setor_id) == $setor->id)>{{ $setor->sigla }} — {{ $setor->nome }}</option>
                @endforeach
            </select>
            @error('setor_id') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="ramal" class="block text-sm font-semibold">Ramal <span class="font-normal text-slate-500 dark:text-zinc-400">(se tiver)</span></label>
            <input id="ramal" name="ramal" value="{{ old('ramal', $user->ramal) }}" inputmode="numeric" maxlength="20" class="{{ $campo }}">
            @error('ramal') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email_aviso" class="block text-sm font-semibold">E-mail para avisos</label>
            <input id="email_aviso" name="email_aviso" type="email" value="{{ old('email_aviso', $user->email_aviso) }}" maxlength="255" autocomplete="email" autocapitalize="none" spellcheck="false" placeholder="nome@smsub.prefeitura.sp.gov.br" class="{{ $campo }}">
            <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">
                @if ($user->emailParaAvisos())
                    As respostas da TI e o aviso de chamado resolvido vão para {{ $user->emailParaAvisos() }}.
                @else
                    Preencha para receber por e-mail as respostas da TI e o aviso de chamado resolvido. Sem ele, os avisos aparecem só no sininho.
                @endif
            </p>
            @error('email_aviso') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
        </div>

        @if ($user->ehEquipeTi())
            <fieldset class="rounded-xl border border-slate-200 p-4 dark:border-grafite-800">
                <legend class="px-1 text-sm font-semibold">Ausência</legend>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="ausente" value="1" @checked(old('ausente', $user->estaAusente())) class="mt-1 size-5 accent-blue-700">
                    <span>Estou ausente (férias, folga, curso)
                        <span class="block text-sm text-slate-500 dark:text-zinc-400">Enquanto isso, você não aparece para os funcionários escolherem ao abrir chamado.</span></span>
                </label>
                <div class="mt-3">
                    <label for="ausente_ate" class="block text-sm font-semibold">Volto em <span class="font-normal text-slate-500 dark:text-zinc-400">(opcional; depois desse dia a ausência termina sozinha)</span></label>
                    <input id="ausente_ate" name="ausente_ate" type="date" min="{{ today()->toDateString() }}" value="{{ old('ausente_ate', $user->estaAusente() ? $user->ausente_ate?->toDateString() : '') }}" class="{{ $campo }}">
                    @error('ausente_ate') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </fieldset>
        @endif

        <button type="submit" class="w-full rounded-xl bg-blue-700 px-5 py-3.5 font-semibold text-white hover:bg-blue-800">Salvar</button>
    </form>

    <p class="mt-4 text-sm"><a href="{{ route('inicio') }}" class="text-slate-600 underline dark:text-zinc-400">Voltar</a></p>
@endsection
