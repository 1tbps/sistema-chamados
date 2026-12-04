{{-- Portal do funcionário: abrir chamado. Ver design/telas/*/01-portal-abrir-chamado.png e 12-portal-vazio.png --}}
@extends('layouts.app', ['titulo' => 'Abrir chamado'])

@section('pagina')
    <h1 class="font-display text-3xl font-bold sm:text-4xl">Olá, {{ Str::before(auth()->user()->nome, ' ') }}. Como podemos ajudar?</h1>
    <p class="mt-2 text-slate-600 dark:text-zinc-400">{{ \App\Support\Aparencia::boasVindas() }}</p>

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
        <livewire:portal.abrir-chamado />

        <aside class="space-y-6">
            <livewire:portal.meus-chamados-recentes />
            <livewire:portal.meu-resumo />

            @if ($perguntas->isNotEmpty())
                <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-grafite-800 dark:bg-grafite-900">
                    <h2 class="font-display text-lg font-semibold">Perguntas frequentes</h2>
                    <div class="mt-2 divide-y divide-slate-200 dark:divide-grafite-800">
                        @foreach ($perguntas as $artigo)
                            <details class="group py-3">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-[15px]">
                                    {{ $artigo->titulo }}
                                    <svg class="shrink-0 transition group-open:rotate-90" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                </summary>
                                <div class="artigo mt-2 text-sm text-slate-600 dark:text-zinc-400">{!! $artigo->conteudoHtml() !!}</div>
                                <a href="{{ route('portal.artigo', $artigo->slug) }}" class="mt-1 inline-block text-sm text-blue-700 underline dark:text-blue-400">Abrir artigo</a>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection
