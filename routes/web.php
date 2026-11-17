<?php

use App\Enums\Perfil;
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
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [GoogleController::class, 'sair'])->name('sair');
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

    // Telas provisórias; serão substituídas nas próximas tarefas.
    Route::view('/portal', 'provisorio', ['area' => 'Portal'])->name('portal');

    Route::view('/painel', 'provisorio', ['area' => 'Painel da TI'])
        ->middleware('perfil:'.implode(',', [Perfil::Tecnico->value, Perfil::Coordenador->value, Perfil::Administrador->value]))
        ->name('painel');
});
