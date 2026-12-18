<?php

namespace App\Support;

use App\Models\Configuracao;
use Illuminate\Support\Facades\Crypt;
use Minishlink\WebPush\VAPID;

/**
 * Chaves VAPID das notificações no celular: identificam este servidor para o Google
 * e a Apple. Geradas sozinhas no primeiro uso e guardadas em configuracoes (a
 * privada cifrada com a APP_KEY), então entram no backup do banco.
 * Trocar as chaves desliga as notificações de todos os aparelhos já ativados.
 */
class WebPushChaves
{
    private const CHAVE = 'push.vapid';

    /** @return array{publica: string, privada: string} */
    public static function chaves(): array
    {
        $salvas = Configuracao::valor(self::CHAVE);
        if (is_array($salvas) && isset($salvas['publica'], $salvas['privada'])) {
            return ['publica' => $salvas['publica'], 'privada' => Crypt::decryptString($salvas['privada'])];
        }

        $novas = VAPID::createVapidKeys();
        Configuracao::definir(self::CHAVE, ['publica' => $novas['publicKey'], 'privada' => Crypt::encryptString($novas['privateKey'])]);

        return ['publica' => $novas['publicKey'], 'privada' => $novas['privateKey']];
    }

    public static function publica(): string
    {
        return self::chaves()['publica'];
    }

    /** Contato exigido pelo Google e pela Apple: o e-mail remetente ou o endereço do sistema. */
    public static function contato(): string
    {
        $email = (string) config('mail.from.address');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && ! str_ends_with($email, '.test') && ! str_contains($email, 'example')) {
            return 'mailto:'.$email;
        }

        return str_starts_with((string) config('app.url'), 'https://') ? (string) config('app.url') : 'mailto:ti@localhost.localdomain';
    }
}
