<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <style>
        :root { --bg:#F4F6F9; --card:#FFFFFF; --line:#E2E8F0; --text:#0F172A; --muted:#5B6576; --ok:#047857; --okbg:#ECFDF5; --err:#B91C1C; --errbg:#FEF2F2; --accent:#1D4ED8; }
        @media (prefers-color-scheme: dark) { :root { --bg:#0E0F11; --card:#17181B; --line:#26282D; --text:#EDEDEF; --muted:#8B8D94; --ok:#86EFAC; --okbg:#10261F; --err:#FCA5A5; --errbg:#2B1416; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; background: var(--bg); color: var(--text); font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { width: 100%; max-width: 520px; display: flex; flex-direction: column; gap: 20px; }
        .marca { display: flex; align-items: center; gap: 12px; }
        .logo { width: 44px; height: 44px; border-radius: 12px; background: var(--accent); color: #fff; display: flex; align-items: center; justify-content: center; }
        h1 { margin: 0; font-size: 26px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 8px 20px; }
        .linha { display: flex; justify-content: space-between; gap: 16px; padding: 12px 0; border-bottom: 1px solid var(--line); font-size: 15px; }
        .linha:last-child { border-bottom: none; }
        .rotulo { color: var(--muted); }
        .ok { color: var(--ok); font-weight: 600; }
        .erro { color: var(--err); font-weight: 600; }
        .aviso { padding: 12px 14px; border-radius: 12px; font-size: 14px; line-height: 1.5; }
        .aviso.ok { background: var(--okbg); font-weight: 500; }
        .aviso.erro { background: var(--errbg); font-weight: 500; }
        footer { text-align: center; font-size: 12px; color: var(--muted); }
    </style>
</head>
<body>
<main>
    <div class="marca">
        <div class="logo" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/></svg>
        </div>
        <div>
            <h1>{{ config('app.name') }}</h1>
            <span class="rotulo">Verificação do ambiente</span>
        </div>
    </div>

    @if ($banco['ok'])
        <div class="aviso ok">Tudo funcionando. O ambiente está pronto para o desenvolvimento.</div>
    @else
        <div class="aviso erro">O sistema subiu, mas não conseguiu falar com o banco de dados.</div>
    @endif

    <div class="card">
        <div class="linha"><span class="rotulo">Laravel</span><span>{{ app()->version() }}</span></div>
        <div class="linha"><span class="rotulo">PHP</span><span>{{ PHP_VERSION }}</span></div>
        <div class="linha">
            <span class="rotulo">Banco de dados</span>
            @if ($banco['ok'])
                <span class="ok">Conectado · {{ $banco['nome'] }}</span>
            @else
                <span class="erro">Sem conexão</span>
            @endif
        </div>
        @if ($banco['ok'])
            <div class="linha"><span class="rotulo">Versão do banco</span><span>{{ $banco['versao'] }}</span></div>
        @elseif (! empty($banco['erro']))
            <div class="linha"><span class="rotulo">Erro</span><span class="erro" style="font-weight:400;text-align:right">{{ $banco['erro'] }}</span></div>
        @endif
        <div class="linha"><span class="rotulo">Fuso horário</span><span>{{ config('app.timezone') }}</span></div>
        <div class="linha"><span class="rotulo">Agora</span><span>{{ now()->format('d/m/Y H:i') }}</span></div>
    </div>

    <footer>© 2026 Fernando José Ardezzoni · 1tbps.com.br</footer>
</main>
</body>
</html>
