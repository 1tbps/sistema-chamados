<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Login com usuário (e-mail) e senha, alternativa ao Google. Vale para as contas
 * locais: as criadas pela TI em Configurações > Pessoas e a conta de emergência.
 */
class SenhaController extends Controller
{
    public function entrar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'email'],
            'senha' => ['required', 'string'],
        ], [], ['senha' => 'senha']);

        $email = Str::lower(trim($dados['email']));
        $chave = 'login-senha:'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($chave, 5)) {
            $segundos = RateLimiter::availableIn($chave);

            return back()->withInput($request->only('email'))
                ->with('erro', "Muitas tentativas. Tente de novo em {$segundos} segundos.");
        }

        $user = User::where('email', $email)->where('tipo_conta', TipoConta::Local)->first();
        $senhaOk = $user && $user->password && Hash::check($dados['senha'], $user->password);

        if (! $senhaOk) {
            RateLimiter::hit($chave, 300);
            Log::warning('Login com senha recusado', ['email' => $email, 'ip' => $request->ip()]);

            return back()->withInput($request->only('email'))->with('erro', 'E-mail ou senha incorretos.');
        }

        RateLimiter::clear($chave);
        if ($user->situacao !== SituacaoCadastro::Ativo) {
            return back()->withInput($request->only('email'))->with('erro', GoogleController::mensagemBloqueio($user));
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->update(['ultimo_acesso_em' => now()]);
        Log::info('Login com senha', ['email' => $user->email, 'ip' => $request->ip()]);

        return $user->trocar_senha ? redirect()->route('senha') : redirect()->intended(route('inicio'));
    }

    public function formulario(Request $request): View
    {
        abort_unless($request->user()->tipo_conta === TipoConta::Local, 404);

        return view('auth.trocar-senha', ['obrigatoria' => $request->user()->trocar_senha]);
    }

    public function salvar(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->tipo_conta === TipoConta::Local, 404);

        $request->validate([
            'senha_atual' => ['required', 'current_password'],
            'senha' => ['required', 'confirmed', 'different:senha_atual', Password::min(8)->letters()->numbers()],
        ], [
            'senha_atual.current_password' => 'A senha atual está incorreta.',
            'senha.different' => 'A nova senha precisa ser diferente da atual.',
        ], ['senha_atual' => 'senha atual', 'senha' => 'nova senha']);

        $user->password = $request->input('senha'); // o modelo guarda só o hash
        $user->trocar_senha = false;
        $user->save();

        // Encerra as outras sessões abertas com a senha antiga.
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();

        return redirect()->route('inicio')->with('aviso', 'Senha alterada.');
    }
}
