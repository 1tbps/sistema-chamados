<?php

namespace App\Notifications\Canais;

use App\Models\PushInscricao;
use App\Support\WebPushChaves;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use RuntimeException;

/**
 * Canal "celular": manda o aviso como notificação para cada aparelho em que a pessoa
 * ativou (Web Push, pelos servidores do Google e da Apple). Aparelho que desativou
 * ou desinstalou o app é apagado. Sem internet (o servidor ainda não entrou no
 * firewall, ver fortinet-login no servidor), tenta de novo por uns 30 segundos e,
 * se não der, devolve o erro para a fila tentar mais tarde.
 */
class PushCanal
{
    public const TENTATIVAS = 4;

    public const ESPERA_SEGUNDOS = 5;

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toPush') || ! method_exists($notifiable, 'pushInscricoes')) {
            return;
        }
        $pendentes = $notifiable->pushInscricoes()->get();
        if ($pendentes->isEmpty()) {
            return;
        }

        $conteudo = json_encode($notification->toPush($notifiable), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $chaves = WebPushChaves::chaves();
        $push = $this->webPush($chaves);

        for ($tentativa = 1; ; $tentativa++) {
            $semRede = $this->enviar($push, $pendentes, $conteudo);
            if ($semRede->isEmpty()) {
                return;
            }
            if ($tentativa >= self::TENTATIVAS) {
                throw new RuntimeException('Sem conexão com a internet para mandar a notificação ao celular.');
            }
            sleep($this->espera());
            $pendentes = $semRede;
        }
    }

    /** Segundos entre as tentativas sem rede (o servidor entra no firewall em até 15 s). */
    protected function espera(): int
    {
        return self::ESPERA_SEGUNDOS;
    }

    protected function webPush(array $chaves): WebPush
    {
        return new WebPush(
            ['VAPID' => ['subject' => WebPushChaves::contato(), 'publicKey' => $chaves['publica'], 'privateKey' => $chaves['privada']]],
            ['TTL' => 86400, 'urgency' => 'high'],
            new \GuzzleHttp\Client(['timeout' => 8, 'connect_timeout' => 8]),
        );
    }

    /**
     * Envia para os aparelhos e devolve os que ficaram sem resposta (sem rede).
     *
     * @param  Collection<int, PushInscricao>  $inscricoes
     * @return Collection<int, PushInscricao>
     */
    protected function enviar(WebPush $push, Collection $inscricoes, string $conteudo): Collection
    {
        foreach ($inscricoes as $inscricao) {
            $push->queueNotification(Subscription::create([
                'endpoint' => $inscricao->endpoint,
                'keys' => ['p256dh' => $inscricao->chave_p256dh, 'auth' => $inscricao->chave_auth],
            ]), $conteudo);
        }

        $semRede = collect();
        foreach ($push->flush() as $relatorio) {
            $inscricao = $inscricoes->firstWhere('endpoint', $relatorio->getEndpoint());
            if ($relatorio->isSuccess() || ! $inscricao) {
                continue;
            }
            if ($relatorio->isSubscriptionExpired()) {
                $inscricao->delete();   // desativou as notificações ou desinstalou o app
            } elseif ($relatorio->getResponse() === null) {
                $semRede->push($inscricao);
            } else {
                Log::warning('Notificação no celular recusada', ['usuario' => $inscricao->user_id, 'motivo' => $relatorio->getReason()]);
            }
        }

        return $semRede;
    }
}
