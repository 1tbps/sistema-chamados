<?php

namespace App\Support;

use App\Models\Configuracao;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Envio de e-mail pela conta da TI, configurado em Configurações > E-mails.
 * Enquanto não estiver ligado, os e-mails vão só para o log (nada sai).
 * Chave: email.smtp = {ligado, host, porta, criptografia, usuario, senha (criptografada), de_email, de_nome}
 */
class Email
{
    public const CHAVE = 'email.smtp';

    public static function dados(): array
    {
        try {
            return (array) Configuracao::valor(self::CHAVE, []);
        } catch (Throwable) {
            return [];
        }
    }

    public static function ligado(): bool
    {
        $d = self::dados();

        return ! empty($d['ligado']) && ! empty($d['host']) && ! empty($d['de_email']);
    }

    public static function senha(): ?string
    {
        $cifrada = self::dados()['senha'] ?? null;
        if (! $cifrada) {
            return null;
        }
        try {
            return Crypt::decryptString($cifrada);
        } catch (Throwable) {
            return null; // APP_KEY mudou: é preciso digitar a senha de novo
        }
    }

    /** Aplica a configuração ao Laravel (chamado no início de cada requisição e da fila). */
    public static function aplicar(): void
    {
        if (! self::ligado()) {
            return;
        }
        $d = self::dados();
        $cripto = $d['criptografia'] ?? 'tls';

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $d['host'],
            'mail.mailers.smtp.port' => (int) ($d['porta'] ?? 587),
            // smtps = SSL direto (porta 465); smtp = STARTTLS quando o servidor oferece (587)
            'mail.mailers.smtp.scheme' => $cripto === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $d['usuario'] ?? null,
            'mail.mailers.smtp.password' => self::senha(),
            'mail.from.address' => $d['de_email'],
            'mail.from.name' => $d['de_nome'] ?? Aparencia::nome(),
        ]);
        app()->forgetInstance('mail.manager');
        app()->forgetInstance('mailer');
        \Illuminate\Support\Facades\Mail::clearResolvedInstances();
    }
}
