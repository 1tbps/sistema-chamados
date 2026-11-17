<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\DominiosCorporativos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Login com a conta Google. A senha é digitada só na página do Google; aqui
 * recebemos apenas nome, e-mail, foto e o identificador da conta.
 */
class GoogleController extends Controller
{
    public function redirecionar(): SymfonyRedirect
    {
        if (blank(config('services.google.client_id'))) {
            return $this->erro('O login com Google não está ativado. Use o usuário e a senha.');
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function retorno(): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Falha no retorno do login Google', ['erro' => $e->getMessage()]);

            return $this->erro('Não foi possível entrar com o Google. Tente de novo.');
        }

        $email = Str::lower((string) $google->getEmail());
        if ($email === '' || ! ($google->user['email_verified'] ?? false)) {
            return $this->erro('O Google não confirmou o seu e-mail. Use uma conta com e-mail verificado.');
        }

        $user = User::where('google_id', $google->getId())->first()
            ?? User::where('email', $email)->first();

        if ($user?->tipo_conta === TipoConta::Local) {
            return $this->erro('Esta conta entra com usuário e senha, não com o Google.');
        }

        if (! $user) {
            $corporativa = DominiosCorporativos::contem($email);
            $user = User::create([
                'nome' => $google->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'google_id' => $google->getId(),
                'foto_url' => $google->getAvatar(),
                'tipo_conta' => $corporativa ? TipoConta::Corporativa : TipoConta::Pessoal,
                'perfil' => Perfil::Funcionario,
                'situacao' => $corporativa ? SituacaoCadastro::Ativo : SituacaoCadastro::Pendente,
            ]);
        } else {
            // Primeira entrada de quem foi cadastrado antes pela TI: liga a conta Google.
            if (! $user->google_id) {
                $user->google_id = $google->getId();
                $user->nome = $google->getName() ?: $user->nome;
            }
            $user->foto_url = $google->getAvatar();
        }

        if (in_array($user->situacao, [SituacaoCadastro::Recusado, SituacaoCadastro::Desativado], true)) {
            $user->save();

            return $this->erro(self::mensagemBloqueio($user));
        }

        $user->ultimo_acesso_em = now();
        $user->save();

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('inicio'));
    }

    public function sair(): RedirectResponse
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    }

    public static function mensagemBloqueio(User $user): string
    {
        if ($user->situacao === SituacaoCadastro::Recusado) {
            return 'O seu cadastro não foi aprovado pela TI.'
                .($user->motivo_recusa ? ' Motivo: '.$user->motivo_recusa : '');
        }

        return 'O seu acesso está desativado. Fale com a TI.';
    }

    private function erro(string $mensagem): RedirectResponse
    {
        return redirect()->route('login')->with('erro', $mensagem);
    }
}
