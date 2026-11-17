<?php

use App\Models\Anexo;
use App\Models\Artigo;
use App\Models\Chamado;
use App\Http\Controllers\Auth\EmergenciaController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\PrimeiroAcessoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Página temporária: confirma que o ambiente está funcionando.
// Será substituída pelo portal do funcionário na Fase 2.
Route::get('/', function () {
    try {
        $versao = DB::selectOne('select version() as v')->v;
        $banco = ['ok' => true, 'nome' => DB::connection()->getDatabaseName(), 'versao' => $versao];
    } catch (\Throwable $e) {
        $banco = ['ok' => false, 'erro' => config('app.debug') ? $e->getMessage() : null];
    }

    return view('welcome', ['banco' => $banco]);
});

// Login com Google
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::get('/auth/google', [GoogleController::class, 'redirecionar'])->name('login.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'retorno'])->name('login.google.retorno');
    // Acesso de emergência (conta local com senha), para quando o Google falhar
    Route::get('/login/emergencia', [EmergenciaController::class, 'formulario'])->name('emergencia');
    Route::post('/login/emergencia', [EmergenciaController::class, 'entrar']);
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
    // Guarda o tema escolhido no botão Claro/Escuro.
    Route::post('/tema', function (Request $request) {
        $tema = $request->validate(['tema' => ['required', 'in:claro,escuro']])['tema'];
        $request->user()->update(['tema' => $tema]);

        return response()->noContent();
    })->name('tema');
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
    Route::get('/meus-chamados/{chamado}', function (Chamado $chamado) {
        // Funcionário só abre os próprios chamados (a TI usa o painel).
        abort_unless($chamado->solicitante_id === auth()->id(), 404);

        return view('portal.chamado', compact('chamado'));
    })->name('portal.chamado');

    // Painel da TI (técnico, coordenador e administrador)
    Route::middleware('can:equipe-ti')->prefix('painel')->group(function () {
        // O painel com indicadores vem na Fase 5; por enquanto abre a fila.
        Route::redirect('/', '/painel/fila')->name('painel');
        Route::view('/fila', 'painel.fila')->name('painel.fila');
        Route::view('/respostas-prontas', 'painel.respostas')->name('painel.respostas');
        Route::view('/cadastros', 'painel.cadastros')->name('painel.cadastros');
        Route::middleware('can:administrar')->group(function () {
            Route::view('/configuracoes', 'painel.configuracoes')->name('painel.configuracoes');
            Route::view('/configuracoes/tipos-e-campos', 'painel.configuracoes-tipos')->name('painel.configuracoes.tipos');
            Route::view('/configuracoes/prazos', 'painel.configuracoes-prazos')->name('painel.configuracoes.prazos');
            Route::view('/configuracoes/pessoas', 'painel.configuracoes-pessoas')->name('painel.configuracoes.pessoas');
            Route::view('/configuracoes/emails', 'painel.configuracoes-emails')->name('painel.configuracoes.emails');
        });
        Route::view('/chamados/novo', 'painel.novo-chamado')->name('painel.novo');
        Route::get('/chamados/{chamado}', fn (Chamado $chamado) => view('painel.chamado', compact('chamado')))->name('painel.chamado');
    });
});
