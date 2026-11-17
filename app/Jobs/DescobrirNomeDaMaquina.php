<?php

namespace App\Jobs;

use App\Models\Chamado;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Descobre o nome do computador pelo IP (DNS reverso), em segundo plano para
 * não atrasar a abertura do chamado. Ex.: 10.21.177.1 → SUBMPC001.dominio.local
 */
class DescobrirNomeDaMaquina implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $chamadoId) {}

    public function handle(): void
    {
        $chamado = Chamado::find($this->chamadoId);
        if (! $chamado?->ip_origem || $chamado->maquina) {
            return;
        }

        $nome = self::resolver($chamado->ip_origem);
        if ($nome) {
            $chamado->maquina = $nome;
            $chamado->saveQuietly();
        }
    }

    /** Nome pelo DNS reverso, ou null se não houver registro. */
    public static function resolver(string $ip): ?string
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }
        $nome = @gethostbyaddr($ip);

        return $nome && $nome !== $ip ? mb_substr($nome, 0, 255) : null;
    }
}
