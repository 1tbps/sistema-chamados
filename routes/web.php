<?php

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
