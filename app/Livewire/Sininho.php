<?php

namespace App\Livewire;

use App\Enums\Perfil;
use App\Notifications\Aviso;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Sininho do topo: avisos não lidos e os últimos recebidos.
 *
 * A cada atualização, os avisos que chegaram desde a última conferência vão para
 * o navegador (evento "avisos-novos"), que mostra o toast, toca o som e pisca o
 * título da aba (resources/js/alertas.js). O ponto de partida fica na sessão,
 * para não repetir alertas ao trocar de página nem em outra aba.
 */
class Sininho extends Component
{
    /** Avisos mais antigos que isso nunca viram alerta (ex.: ao entrar no dia seguinte). */
    private const JANELA_MINUTOS = 5;

    public function marcarTodas(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    /** Só administradores: manda um aviso de teste para si mesmo e já alerta na tela. */
    public function testarAlerta(bool $urgente = false): void
    {
        $user = Auth::user();
        abort_unless($user->perfil === Perfil::Administrador, 403);
        $user->notifyNow(Aviso::teste($urgente));
    }

    public function render()
    {
        $user = Auth::user();
        $this->alertarNovos($user);

        return view('livewire.sininho', [
            'naoLidos' => $user->unreadNotifications()->count(),
            'avisos' => $user->notifications()->latest()->limit(10)->get(),
        ]);
    }

    private function alertarNovos($user): void
    {
        $agora = now();
        $limite = $agora->copy()->subMinutes(self::JANELA_MINUTOS);
        $desde = session('avisos.desde');
        $desde = $desde ? Carbon::parse($desde)->setTimezone(config('app.timezone'))->max($limite) : null;
        $jaAlertados = session('avisos.alertados', []);

        // Primeira página da sessão: só marca o ponto de partida, sem alertar o que já estava lá.
        if (! $desde) {
            $agora = $agora->startOfSecond();
            session([
                'avisos.desde' => $agora->toIso8601String(),
                'avisos.alertados' => $user->unreadNotifications()->where('created_at', '>=', $agora)->pluck('id')->all(),
            ]);

            return;
        }

        $novos = $user->unreadNotifications()
            ->where('created_at', '>=', $desde)
            ->whereNotIn('id', $jaAlertados)
            ->oldest()->limit(5)->get();

        if ($novos->isEmpty()) {
            return;
        }

        // Guarda o horário do último alertado e os ids desse mesmo segundo (o banco guarda só segundos).
        $ultimo = $novos->last()->created_at;
        session([
            'avisos.desde' => $ultimo->toIso8601String(),
            'avisos.alertados' => $novos->filter(fn ($n) => $n->created_at->equalTo($ultimo))->pluck('id')
                ->merge($ultimo->equalTo($desde) ? $jaAlertados : [])->unique()->values()->all(),
        ]);

        $this->dispatch('avisos-novos', avisos: $novos->map(fn ($n) => [
            'id' => $n->id,
            'titulo' => $n->data['titulo'] ?? 'Aviso',
            'texto' => $n->data['texto'] ?? '',
            'url' => route('avisos.abrir', $n->id),
            'tipo' => $n->data['tipo'] ?? 'geral',
            'prioridade' => $n->data['prioridade'] ?? null,
        ])->values()->all());
    }
}
