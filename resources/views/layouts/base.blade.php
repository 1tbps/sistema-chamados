@php
    // Tema escolhido pela pessoa (salvo na conta) ou nulo = segue o navegador.
    $temaConta = auth()->user()?->tema;
@endphp
<!DOCTYPE html>
<html lang="pt-BR" @if ($temaConta) data-theme="{{ $temaConta === 'escuro' ? 'dark' : 'light' }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($titulo) ? $titulo.' · ' : '' }}{{ \App\Support\Aparencia::nome() }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    {{-- App no celular (PWA) --}}
    <link rel="manifest" href="{{ route('manifest') }}">
    <meta name="theme-color" content="{{ \App\Support\Aparencia::cor() }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Support\Aparencia::nome() }}">
    <script>
        // Aplica o tema antes de desenhar a página (evita piscar claro→escuro).
        (function () {
            var html = document.documentElement;
            if (html.dataset.theme) return;
            var salvo = null;
            try { salvo = localStorage.getItem('tema'); } catch (e) {}
            // Sem escolha da pessoa: usa o tema padrão definido em Configurações.
            html.dataset.theme = salvo || @json(\App\Support\Aparencia::temaPadrao() === 'escuro' ? 'dark' : 'light');
        })();
    </script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($cssCor = \App\Support\Aparencia::cssCor(\App\Support\Aparencia::corDe(auth()->user())))
        <style>{!! $cssCor !!}</style>
    @endif
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased dark:bg-grafite-950 dark:text-zinc-100">
    @yield('conteudo')
</body>
</html>
