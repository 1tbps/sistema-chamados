<?php

namespace App\Notifications;

use App\Support\Aparencia;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Notifications\Canais\PushCanal;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso do sistema: aparece no sininho e, quando $email = true, também vai por
 * e-mail. Quem decide quem recebe o quê é App\Support\Avisos.
 */
class Aviso extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $titulo,
        public string $texto,
        public string $url,
        public bool $email = false,
        public string $tipo = 'geral',
        public ?string $prioridade = null,
    ) {}

    /** Aviso de teste (botão do sininho e comando chamados:testar-aviso). Nunca vai por e-mail. */
    public static function teste(bool $urgente = false): self
    {
        return $urgente
            ? new self('Novo chamado #TESTE (urgente)', 'Aviso de teste: assim aparece um chamado urgente. Pode ignorar.', route('inicio'), tipo: 'chamado_aberto', prioridade: 'urgente')
            : new self('Aviso de teste', 'Assim aparecem os avisos novos: no sininho, neste quadro e com som. Pode ignorar.', route('inicio'), tipo: 'teste');
    }

    public function via(object $notifiable): array
    {
        // Sem um e-mail que receba mensagens (conta só com usuário, ou da rede sem o
        // e-mail para avisos preenchido), vai apenas o aviso no sininho.
        $destino = method_exists($notifiable, 'emailParaAvisos') ? $notifiable->emailParaAvisos() : null;

        $canais = $this->email && $destino ? ['database', 'mail'] : ['database'];
        // Celular: só para quem ativou as notificações em algum aparelho.
        if (method_exists($notifiable, 'pushInscricoes') && $notifiable->pushInscricoes()->exists()) {
            $canais[] = PushCanal::class;
        }

        return $canais;
    }

    public function toArray(object $notifiable): array
    {
        // A prioridade (só em chamado novo) escolhe o toque do alerta: urgente insiste.
        return ['titulo' => $this->titulo, 'texto' => $this->texto, 'url' => $this->url, 'tipo' => $this->tipo]
            + ($this->prioridade ? ['prioridade' => $this->prioridade] : []);
    }

    /** Notificação no celular: tocar abre o aviso (e o marca como lido, como no sininho). */
    public function toPush(object $notifiable): array
    {
        return [
            'titulo' => $this->titulo,
            'texto' => $this->texto,
            'url' => $this->id ? route('avisos.abrir', $this->id) : $this->url,
            'tag' => $this->id ?? $this->tipo,
            'urgente' => $this->prioridade === 'urgente',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $primeiroNome = \Illuminate\Support\Str::before(trim((string) $notifiable->nome), ' ');

        return (new MailMessage)
            ->subject($this->titulo.' · '.Aparencia::nome())
            ->greeting("Olá, $primeiroNome!")
            ->line($this->texto)
            ->action('Abrir no sistema', $this->url)
            ->salutation('Equipe de TI');
    }
}
