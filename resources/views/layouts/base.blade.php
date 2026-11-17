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
    <title>{{ isset($titulo) ? $titulo.' · ' : '' }}{{ config('app.name') }}</title>
    <script>
        // Aplica o tema antes de desenhar a página (evita piscar claro→escuro).
        (function () {
            var html = document.documentElement;
            if (html.dataset.theme) return;
            var salvo = null;
            try { salvo = localStorage.getItem('tema'); } catch (e) {}
            html.dataset.theme = salvo || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        })();
    </script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased dark:bg-grafite-950 dark:text-zinc-100">
    @yield('conteudo')
</body>
</html>
