<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActiveDirectory;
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
 * Login com usuário e senha, alternativa ao Google:
 * - contas locais (e-mail + senha): as criadas pela TI em Configurações > Pessoas
 *   e a conta de emergência;
 * - usuário da rede (Active Directory), quando AD_ATIVO=true: "d692509" ou
 *   "d692509@rede.sp" com a senha do Windows.
 */
class SenhaController extends Controller
{
    public function entrar(Request $request, ActiveDirectory $ad): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'senha' => ['required', 'string', 'max:255'],
        ], [], ['email' => 'usuário', 'senha' => 'senha']);

        $email = Str::lower(trim($dados['email']));
        $chave = 'login-senha:'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($chave, 5)) {
            $segundos = RateLimiter::availableIn($chave);

            return back()->withInput($request->only('email'))
                ->with('erro', "Muitas tentativas. Tente de novo em {$segundos} segundos.");
        }

        $user = User::where('email', $email)->where('tipo_conta', TipoConta::Local)->first();
        $senhaOk = $user && $user->password && Hash::check($dados['senha'], $user->password);

        // Não é conta local: tenta o usuário da rede no AD.
        if (! $user && $ad->ativo() && $ad->nomeCompleto($email) !== null) {
            try {
                $pessoa = $ad->autenticar($email, $dados['senha']);
            } catch (\RuntimeException) {
                return back()->withInput($request->only('email'))
                    ->with('erro', 'Não foi possível falar com o servidor da rede (AD). Tente de novo em instantes ou fale com a TI.');
            }
            if ($pessoa && ! $pessoa['acesso']) {
                RateLimiter::clear($chave);
                Log::warning('Login AD fora do grupo de acesso', ['usuario' => $pessoa['usuario']]);

                return back()->withInput($request->only('email'))->with('erro', 'O seu usuário da rede não tem permissão para usar a Central de Chamados. Fale com a TI.');
            }
            if ($pessoa) {
                $user = $this->contaDoAd($pessoa);
                if (! $user) {
                    return back()->withInput($request->only('email'))
                        ->with('erro', 'Este e-mail já tem um acesso com senha própria no sistema. Fale com a TI.');
                }
                $senhaOk = true;
            }
        }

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
        Log::info('Login com senha', ['email' => $user->email, 'tipo' => $user->tipo_conta->value, 'ip' => $request->ip()]);

        return $user->trocar_senha ? redirect()->route('senha') : redirect()->intended(route('inicio'));
    }

    /**
     * Encontra ou cria a pessoa que entrou pelo AD. No 1º acesso ela escolhe o setor
     * (tela de primeiro acesso); quem é do grupo da TI já entra como técnico.
     * Devolve null se o e-mail já pertence a uma conta local (não mistura as duas).
     */
    private function contaDoAd(array $pessoa): ?User
    {
        $email = $pessoa['email'] ?? $pessoa['usuario'];
        $user = User::where('usuario_ad', $pessoa['usuario'])->first()
            ?? User::where('email', $email)->first();

        if ($user?->tipo_conta === TipoConta::Local) {
            return null;
        }

        if (! $user) {
            return User::create([
                'nome' => $pessoa['nome'],
                'email' => $email,
                'usuario_ad' => $pessoa['usuario'],
                'tipo_conta' => TipoConta::Ad,
                'perfil' => $pessoa['ti'] ? Perfil::Tecnico : Perfil::Funcionario,
                'situacao' => SituacaoCadastro::Ativo,
            ]);
        }

        // Já existia (entrou antes pelo Google, ou a TI cadastrou pelo chamados:admin): liga
        // ao usuário da rede e, se foi pré-cadastrado só com o usuário, completa com o AD.
        $user->usuario_ad ??= $pessoa['usuario'];
        if ($user->email === $pessoa['usuario'] && $pessoa['email'] && ! User::where('email', $pessoa['email'])->exists()) {
            $user->email = $pessoa['email'];
        }
        // Conta da rede: o nome segue o do AD (corrige pré-cadastros e mudanças de nome).
        if ($user->tipo_conta === TipoConta::Ad) {
            $user->nome = $pessoa['nome'];
        }
        $user->save();

        return $user;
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
