<?php

use App\Models\Anexo;
use App\Models\Artigo;
use App\Models\Chamado;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\PrimeiroAcessoController;
use App\Http\Controllers\Auth\SenhaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Endereço principal: quem já entrou vai para o portal ou o painel; os demais, para o login.
Route::redirect('/', '/inicio');

// App no celular (PWA): descrição do app instalável, com o nome e a cor de Configurações > Aparência.
// O service worker fica em public/sw.js e a página sem conexão em public/offline.html.
Route::get('/manifest.webmanifest', function () {
    $nome = \App\Support\Aparencia::nome();

    return response()->json([
        'id' => '/inicio',
        'name' => $nome,
        'short_name' => \Illuminate\Support\Str::limit($nome, 12, ''),
        'description' => 'Abra e acompanhe chamados da TI.',
        'lang' => 'pt-BR',
        'start_url' => '/inicio',
        'scope' => '/',
        'display' => 'standalone',
        'orientation' => 'portrait',
        'background_color' => '#f1f5f9',
        'theme_color' => \App\Support\Aparencia::cor(),
        'icons' => [
            ['src' => '/icones/app-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/icones/app-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/icones/app-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
        'shortcuts' => [
            ['name' => 'Abrir chamado', 'url' => '/portal', 'icons' => [['src' => '/icones/app-192.png', 'sizes' => '192x192']]],
            ['name' => 'Meus chamados', 'url' => '/meus-chamados', 'icons' => [['src' => '/icones/app-192.png', 'sizes' => '192x192']]],
        ],
    ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
})->name('manifest');

// Verificação do ambiente (versões, banco de dados). Só administradores.
Route::middleware(['auth', 'can:administrar'])->get('/status', function () {
    try {
        $versao = DB::selectOne('select version() as v')->v;
        $banco = ['ok' => true, 'nome' => DB::connection()->getDatabaseName(), 'versao' => $versao];
    } catch (\Throwable $e) {
        $banco = ['ok' => false, 'erro' => config('app.debug') ? $e->getMessage() : null];
    }

    return view('welcome', ['banco' => $banco]);
})->name('status');

// Login com Google ou com usuário e senha (contas criadas pela TI)
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [SenhaController::class, 'entrar'])->name('login.senha');
    Route::get('/auth/google', [GoogleController::class, 'redirecionar'])->name('login.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'retorno'])->name('login.google.retorno');
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [GoogleController::class, 'sair'])->name('sair');
    // Abre um anexo (imagem/PDF na própria aba; o resto baixa). Conferido por chamado e por nota interna.
    Route::get('/anexos/{anexo}', function (Request $request, Anexo $anexo) {
        abort_unless($anexo->podeSerVistoPor($request->user()), 404);
        abort_unless(Illuminate\Support\Facades\Storage::disk('local')->exists($anexo->caminho), 404);

        $inline = $anexo->ehImagem() || $anexo->tipo_mime === 'application/pdf';
        $headers = [
            'Content-Type' => $anexo->tipo_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ];
        if ($anexo->ehImagem()) {
            // Imagem aberta sozinha não roda nada (o leitor de PDF do navegador não aceita sandbox).
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox";
        }

        return Illuminate\Support\Facades\Storage::disk('local')->response($anexo->caminho, $anexo->nome_original, $headers, $inline ? 'inline' : 'attachment');
    })->name('anexo');

    // Clique num aviso do sininho: marca como lido e abre o destino (só endereços do próprio sistema).
    Route::get('/avisos/{id}', function (Request $request, string $id) {
        $aviso = $request->user()->notifications()->findOrFail($id);
        $aviso->markAsRead();
        $url = (string) ($aviso->data['url'] ?? '');

        return redirect()->to(str_starts_with($url, url('/')) ? $url : route('inicio'));
    })->name('avisos.abrir');
    // Notificações no celular (Web Push): chave pública, ativar/desativar neste aparelho e teste.
    Route::get('/push/chave', fn () => response()->json(['chave' => \App\Support\WebPushChaves::publica()]))->name('push.chave');
    Route::post('/push/inscricao', function (Request $request) {
        $dados = $request->validate([
            'endpoint' => ['required', 'string', 'max:500', 'starts_with:https://'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);
        \App\Models\PushInscricao::updateOrCreate(['endpoint' => $dados['endpoint']], [
            'user_id' => $request->user()->id,
            'chave_p256dh' => $dados['keys']['p256dh'],
            'chave_auth' => $dados['keys']['auth'],
            'aparelho' => \Illuminate\Support\Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        return response()->noContent();
    })->name('push.ativar');
    Route::delete('/push/inscricao', function (Request $request) {
        $endpoint = $request->validate(['endpoint' => ['required', 'string', 'max:500']])['endpoint'];
        $request->user()->pushInscricoes()->where('endpoint', $endpoint)->delete();

        return response()->noContent();
    })->name('push.desativar');
    Route::post('/push/teste', function (Request $request) {
        $request->user()->notify(new \App\Notifications\Aviso('Notificações no celular ativadas', 'Assim chegam os avisos da TI neste aparelho. Pode ignorar.', route('inicio'), tipo: 'teste'));

        return response()->noContent();
    })->middleware('throttle:5,1')->name('push.teste');
    // Guarda o tema escolhido no botão Claro/Escuro.
    Route::post('/tema', function (Request $request) {
        $tema = $request->validate(['tema' => ['required', 'in:claro,escuro']])['tema'];
        $request->user()->update(['tema' => $tema]);

        return response()->noContent();
    })->name('tema');
    // Cor escolhida pela pessoa só para a própria tela ("padrao" = cor do sistema).
    Route::post('/cor', function (Request $request) {
        $cor = $request->validate(['cor' => ['required', \Illuminate\Validation\Rule::in([...array_keys(\App\Support\Aparencia::CORES), 'padrao'])]])['cor'];
        $request->user()->update(['cor' => $cor === 'padrao' ? null : $cor]);

        return back();
    })->name('cor');
    // Trocar a própria senha (contas com usuário e senha); obrigatório com senha provisória.
    Route::get('/senha', [SenhaController::class, 'formulario'])->name('senha');
    Route::post('/senha', [SenhaController::class, 'salvar']);
    Route::get('/primeiro-acesso', [PrimeiroAcessoController::class, 'formulario'])->name('primeiro-acesso');
    Route::post('/primeiro-acesso', [PrimeiroAcessoController::class, 'salvar']);
    Route::get('/cadastro-pendente', [PrimeiroAcessoController::class, 'pendente'])->name('cadastro-pendente');
});

// Área de quem está com o cadastro liberado
Route::middleware(['auth', 'liberado'])->group(function () {
    // Depois do login: equipe da TI vai para o painel; funcionário, para o portal.
    Route::get('/inicio', fn (Request $request) => redirect()->route(
        $request->user()->ehEquipeTi() ? 'painel' : 'portal'
    ))->name('inicio');

    // Portal do funcionário: abrir chamado (formulário em App\Livewire\Portal\AbrirChamado).
    Route::get('/portal', fn () => view('portal.inicio', [
        'perguntas' => Artigo::publicosPublicados()->orderByDesc('visualizacoes')->limit(4)->get(),
    ]))->name('portal');

    Route::view('/meus-chamados', 'portal.chamados')->name('portal.chamados');
    Route::get('/meus-dados', [\App\Http\Controllers\MeusDadosController::class, 'formulario'])->name('meus-dados');
    Route::post('/meus-dados', [\App\Http\Controllers\MeusDadosController::class, 'salvar']);

    // Base de conhecimento do portal: só artigos públicos e publicados.
    Route::get('/base', function (Request $request) {
        $busca = trim((string) $request->query('q', ''));
        $artigos = $busca !== ''
            ? \App\Support\BuscaArtigos::sugerir($busca, limite: 30)
            : Artigo::publicosPublicados()->with('tipoChamado')->orderByDesc('visualizacoes')->orderBy('titulo')->get();

        return view('portal.base', ['artigos' => $artigos->load('tipoChamado'), 'busca' => $busca]);
    })->name('portal.base');
    Route::get('/base/{slug}', function (string $slug) {
        $artigo = Artigo::publicosPublicados()->where('slug', $slug)->with('tipoChamado')->firstOrFail();
        $artigo->increment('visualizacoes');

        return view('portal.artigo', compact('artigo'));
    })->name('portal.artigo');
    Route::get('/meus-chamados/{chamado}', function (Chamado $chamado) {
        // Funcionário só abre os próprios chamados (a TI usa o painel).
        abort_unless($chamado->solicitante_id === auth()->id(), 404);

        return view('portal.chamado', compact('chamado'));
    })->name('portal.chamado');

    // Painel da TI (técnico, coordenador e administrador)
    Route::middleware('can:equipe-ti')->prefix('painel')->group(function () {
        Route::view('/', 'painel.dashboard')->name('painel');
        Route::view('/fila', 'painel.fila')->name('painel.fila');
        Route::view('/meus-atendimentos', 'painel.meus-atendimentos')->name('painel.meus');
        Route::view('/respostas-prontas', 'painel.respostas')->name('painel.respostas');
        Route::view('/base-de-conhecimento', 'painel.base')->name('painel.base');
        Route::view('/cadastros', 'painel.cadastros')->name('painel.cadastros');
        Route::view('/relatorios', 'painel.relatorios')->name('painel.relatorios');
        // Planilha (CSV para Excel) com os chamados abertos no período.
        Route::get('/relatorios/planilha', function (Request $request) {
            $dias = in_array((int) $request->query('dias'), \App\Support\Relatorio::PERIODOS, true) ? (int) $request->query('dias') : 7;
            $r = new \App\Support\Relatorio($dias);
            // Evita que o Excel interprete texto como fórmula (=, +, -, @).
            $celula = fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;

            return response()->streamDownload(function () use ($r, $celula) {
                $saida = fopen('php://output', 'w');
                fwrite($saida, "\xEF\xBB\xBF"); // BOM: acentos corretos no Excel
                fputcsv($saida, ['Número', 'Aberto em', 'Assunto', 'Tipo', 'Setor', 'Solicitante', 'Prioridade', 'Status', 'Atendente',
                    'Escolhido por quem abriu', '1ª resposta (min úteis)', 'Solução (min úteis)', 'Dentro do prazo', 'Origem'], ';');
                foreach ($r->abertos() as $c) {
                    $noPrazo = \App\Support\Relatorio::noPrazo($c);
                    fputcsv($saida, array_map($celula, [
                        $c->numero, $c->created_at->format('d/m/Y H:i'), $c->assunto, $c->tipoChamado?->nome, $c->setor?->sigla,
                        $c->solicitante?->nome, $c->prioridade->rotulo(), $c->status->rotulo(), $c->atendente?->nome,
                        $c->escolhido_pelo_solicitante ? 'Sim' : 'Não',
                        \App\Support\Relatorio::minutosAtePrimeiraResposta($c), \App\Support\Relatorio::minutosAteSolucao($c),
                        $noPrazo === null ? '' : ($noPrazo ? 'Sim' : 'Não'), $c->origem?->rotulo(),
                    ]), ';');
                }
                fclose($saida);
            }, 'chamados-'.$r->inicio->format('Y-m-d').'-a-'.$r->fim->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        })->name('painel.relatorios.planilha');
        Route::middleware('can:administrar')->group(function () {
            Route::view('/configuracoes', 'painel.configuracoes')->name('painel.configuracoes');
            Route::view('/configuracoes/tipos-e-campos', 'painel.configuracoes-tipos')->name('painel.configuracoes.tipos');
            Route::view('/configuracoes/prazos', 'painel.configuracoes-prazos')->name('painel.configuracoes.prazos');
            Route::view('/configuracoes/pessoas', 'painel.configuracoes-pessoas')->name('painel.configuracoes.pessoas');
            Route::view('/configuracoes/setores', 'painel.configuracoes-setores')->name('painel.configuracoes.setores');
            Route::view('/configuracoes/emails', 'painel.configuracoes-emails')->name('painel.configuracoes.emails');
        });
        Route::view('/chamados/novo', 'painel.novo-chamado')->name('painel.novo');
        Route::get('/chamados/{chamado}', fn (Chamado $chamado) => view('painel.chamado', compact('chamado')))->name('painel.chamado');
    });
});
