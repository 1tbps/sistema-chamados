<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Página do acesso de emergência (conta criada por `chamados:emergencia`). O envio
 * do formulário é tratado por SenhaController, o mesmo do login com senha.
 */
class EmergenciaController extends Controller
{
    public function formulario(): View
    {
        return view('auth.emergencia');
    }
}
