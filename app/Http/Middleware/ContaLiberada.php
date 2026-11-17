<?php

namespace App\Http\Middleware;

use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Http\Controllers\Auth\GoogleController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Só deixa passar quem já concluiu o primeiro acesso e está com o cadastro ativo.
 * Uso nas rotas: ->middleware(['auth', 'liberado']).
 */
class ContaLiberada
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (in_array($user->situacao, [SituacaoCadastro::Recusado, SituacaoCadastro::Desativado], true)) {
            $mensagem = GoogleController::mensagemBloqueio($user);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('erro', $mensagem);
        }

        if ($user->trocar_senha) {
            return redirect()->route('senha');
        }

        if (! $user->setor_id && $user->tipo_conta !== TipoConta::Local) {
            return redirect()->route('primeiro-acesso');
        }

        if ($user->situacao === SituacaoCadastro::Pendente) {
            return redirect()->route('cadastro-pendente');
        }

        return $next($request);
    }
}
