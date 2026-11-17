<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Acesso de emergência: login com e-mail e senha, só para a conta local criada
 * pelo comando `chamados:emergencia`. Serve para quando o login do Google falhar.
 */
class EmergenciaController extends Controller
{
    public function formulario(): View
    {
        return view('auth.emergencia');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'email'],
            'senha' => ['required', 'string'],
        ], [], ['senha' => 'senha']);

        $chave = 'emergencia:'.Str::lower($dados['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($chave, 5)) {
            $segundos = RateLimiter::availableIn($chave);

            return back()->withInput($request->only('email'))
                ->with('erro', "Muitas tentativas. Tente de novo em {$segundos} segundos.");
        }

        $user = User::where('email', Str::lower($dados['email']))->where('tipo_conta', TipoConta::Local)->first();
        $ok = $user && $user->password && Hash::check($dados['senha'], $user->password)
            && $user->situacao === SituacaoCadastro::Ativo;

        if (! $ok) {
            RateLimiter::hit($chave, 300);
            Log::warning('Tentativa de acesso de emergência recusada', ['email' => $dados['email'], 'ip' => $request->ip()]);

            return back()->withInput($request->only('email'))->with('erro', 'E-mail ou senha incorretos.');
        }

        RateLimiter::clear($chave);
        Auth::login($user);
        $request->session()->regenerate();
        $user->update(['ultimo_acesso_em' => now()]);
        Log::warning('Acesso de emergência usado', ['email' => $user->email, 'ip' => $request->ip()]);

        return redirect()->route('inicio');
    }
}
