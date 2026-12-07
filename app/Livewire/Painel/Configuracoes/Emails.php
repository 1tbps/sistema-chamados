<?php

namespace App\Livewire\Painel\Configuracoes;

use App\Models\Configuracao;
use App\Support\Aparencia;
use App\Support\Email;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Throwable;

/** Configurações > E-mails: conta da TI que envia os avisos (SMTP). */
class Emails extends Component
{
    /** Atalhos para os provedores mais comuns. */
    public const PROVEDORES = [
        'google' => ['Gmail / Google Workspace', 'smtp.gmail.com', 587, 'tls'],
        'microsoft' => ['Microsoft 365 / Outlook', 'smtp.office365.com', 587, 'tls'],
    ];

    public bool $ligado = false;

    public string $host = '';

    public int $porta = 587;

    public string $criptografia = 'tls';

    public string $usuario = '';

    /** Em branco = manter a senha já salva. */
    public string $senha = '';

    public bool $temSenha = false;

    public string $deEmail = '';

    public string $deNome = '';

    public ?string $resultado = null;

    public bool $resultadoErro = false;

    public function mount(): void
    {
        Gate::authorize('administrar');
        $d = Email::dados();
        $this->ligado = (bool) ($d['ligado'] ?? false);
        $this->host = (string) ($d['host'] ?? '');
        $this->porta = (int) ($d['porta'] ?? 587);
        $this->criptografia = (string) ($d['criptografia'] ?? 'tls');
        $this->usuario = (string) ($d['usuario'] ?? '');
        $this->temSenha = ! empty($d['senha']);
        $this->deEmail = (string) ($d['de_email'] ?? '');
        $this->deNome = (string) ($d['de_nome'] ?? Aparencia::nome());
    }

    public function usarProvedor(string $chave): void
    {
        [, $this->host, $this->porta, $this->criptografia] = self::PROVEDORES[$chave];
        if ($this->usuario === '' && $this->deEmail !== '') {
            $this->usuario = $this->deEmail;
        }
    }

    public function salvar(): void
    {
        Gate::authorize('administrar');
        $this->validate([
            'host' => [Rule::requiredIf($this->ligado), 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'porta' => ['required', 'integer', 'between:1,65535'],
            'criptografia' => ['required', Rule::in(['tls', 'ssl', 'nenhuma'])],
            'usuario' => ['nullable', 'string', 'max:255'],
            'senha' => ['nullable', 'string', 'max:255'],
            'deEmail' => [Rule::requiredIf($this->ligado), 'nullable', 'email', 'max:255'],
            'deNome' => ['nullable', 'string', 'max:100'],
        ], ['host.regex' => 'Digite só o endereço do servidor, ex.: smtp.gmail.com'],
            ['host' => 'servidor', 'deEmail' => 'e-mail de envio', 'deNome' => 'nome do remetente']);

        $antes = Email::dados();
        Configuracao::definir(Email::CHAVE, [
            'ligado' => $this->ligado,
            'host' => trim($this->host),
            'porta' => $this->porta,
            'criptografia' => $this->criptografia,
            'usuario' => trim($this->usuario),
            'senha' => $this->senha !== '' ? Crypt::encryptString($this->senha) : ($antes['senha'] ?? null),
            'de_email' => trim($this->deEmail),
            'de_nome' => trim($this->deNome) ?: Aparencia::nome(),
        ]);

        $this->temSenha = $this->temSenha || $this->senha !== '';
        $this->senha = '';
        // A fila de e-mails relê a configuração.
        Artisan::call('queue:restart');
        $this->resultado = $this->ligado ? 'Configuração salva. Os avisos já saem por esta conta.' : 'Configuração salva. O envio está desligado: os e-mails vão só para o log.';
        $this->resultadoErro = false;
    }

    /** Envia agora (sem fila) um e-mail de teste para quem está configurando. */
    public function testar(): void
    {
        Gate::authorize('administrar');
        $this->salvar();
        if (! Email::ligado()) {
            $this->resultado = 'Ligue o envio e preencha servidor e e-mail de envio para testar.';
            $this->resultadoErro = true;

            return;
        }

        $destino = Auth::user()->emailParaAvisos();
        if (! $destino) {
            $this->resultado = 'A sua conta não tem um e-mail que receba mensagens (o login da rede não recebe). Preencha o "E-mail para avisos" em Meus dados e teste de novo.';
            $this->resultadoErro = true;

            return;
        }

        Email::aplicar();
        try {
            Mail::raw("Este é um e-mail de teste da ".Aparencia::nome().".\n\nSe você recebeu, o envio pela conta da TI está funcionando.", function ($m) use ($destino) {
                $m->to($destino)->subject('Teste de e-mail · '.Aparencia::nome());
            });
            $this->resultado = "E-mail de teste enviado para $destino. Confira a caixa de entrada (e o spam).";
            $this->resultadoErro = false;
        } catch (Throwable $e) {
            $this->resultado = 'Não foi possível enviar: '.self::explicar($e->getMessage());
            $this->resultadoErro = true;
        }
    }

    /** Traduz os erros mais comuns do SMTP. */
    public static function explicar(string $erro): string
    {
        $minusculo = strtolower($erro);

        return match (true) {
            str_contains($erro, '5.7.9') || str_contains($minusculo, 'application-specific password') => 'o Google exige uma "senha de app", não a senha normal da conta. Crie em myaccount.google.com/apppasswords (precisa da verificação em duas etapas ligada) e cole aqui no campo Senha.',
            str_contains($erro, '535') || str_contains($erro, '534') || str_contains($minusculo, 'authenticat') => 'usuário ou senha recusados. No Gmail/Workspace use uma "senha de app" (com verificação em duas etapas ligada).',
            str_contains(strtolower($erro), 'connection') || str_contains(strtolower($erro), 'timed out') => 'não conectou ao servidor. Confira o endereço, a porta e se a rede libera a saída SMTP.',
            str_contains(strtolower($erro), 'certificate') || str_contains(strtolower($erro), 'ssl') => 'problema de criptografia. Para a porta 465 use SSL; para a 587, TLS.',
            default => mb_substr($erro, 0, 300),
        };
    }

    public function render()
    {
        return view('livewire.painel.configuracoes.emails');
    }
}
