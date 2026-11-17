<?php

namespace App\Support;

use App\Enums\Prioridade;
use App\Enums\StatusChamado;
use App\Models\Chamado;
use App\Models\Configuracao;
use App\Models\Feriado;
use App\Models\PrazoSla;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Prazos do SLA contados em horário de atendimento (padrão: seg–sex, 9h–17h,
 * sem feriados). O cronômetro para enquanto a TI aguarda o funcionário e
 * enquanto o chamado está resolvido esperando confirmação.
 */
class Sla
{
    /** @var array<string, true>|null datas de feriado ("Y-m-d") */
    private static ?array $feriados = null;

    private static ?array $horario = null;

    /** Limpa os dados guardados em memória (depois de mudar horário ou feriados). */
    public static function esquecer(): void
    {
        self::$feriados = null;
        self::$horario = null;
    }

    /** @return array{dias: list<int>, inicio: string, fim: string} */
    public static function horario(): array
    {
        if (self::$horario === null) {
            $h = (array) Configuracao::valor('atendimento.horario', []);
            self::$horario = [
                'dias' => array_values(array_map('intval', $h['dias'] ?? [1, 2, 3, 4, 5])) ?: [1, 2, 3, 4, 5],
                'inicio' => $h['inicio'] ?? '09:00',
                'fim' => $h['fim'] ?? '17:00',
            ];
        }

        return self::$horario;
    }

    public static function ehDiaUtil(Carbon $dia): bool
    {
        self::$feriados ??= Feriado::pluck('data')->mapWithKeys(fn ($d) => [Carbon::parse($d)->format('Y-m-d') => true])->all();

        return in_array($dia->dayOfWeekIso, self::horario()['dias'], true) && ! isset(self::$feriados[$dia->format('Y-m-d')]);
    }

    /** [abertura, fechamento] do expediente no dia. */
    private static function expediente(Carbon $dia): array
    {
        $h = self::horario();
        [$hi, $mi] = array_map('intval', explode(':', $h['inicio']));
        [$hf, $mf] = array_map('intval', explode(':', $h['fim']));

        return [$dia->copy()->setTime($hi, $mi), $dia->copy()->setTime($hf, $mf)];
    }

    /** Soma minutos de horário de atendimento a partir de um momento. */
    public static function somar(DateTimeInterface $inicio, int $minutos): Carbon
    {
        $t = Carbon::instance($inicio)->copy()->setSecond(0)->setMicrosecond(0);

        for ($i = 0; $i < 3660; $i++) {
            [$abre, $fecha] = self::expediente($t);
            if (! self::ehDiaUtil($t) || $t->greaterThanOrEqualTo($fecha)) {
                $t = $abre->addDay();

                continue;
            }
            if ($t->lessThan($abre)) {
                $t = $abre;
            }
            $disponivel = (int) $t->diffInMinutes($fecha, true);
            if ($minutos <= $disponivel) {
                return $t->addMinutes($minutos);
            }
            $minutos -= $disponivel;
            $t = $abre->addDay();
        }

        return $t;
    }

    /** Minutos de horário de atendimento entre dois momentos. */
    public static function minutosEntre(DateTimeInterface $de, DateTimeInterface $ate): int
    {
        $a = Carbon::instance($de)->copy();
        $b = Carbon::instance($ate)->copy();
        if ($b->lessThanOrEqualTo($a)) {
            return 0;
        }

        $total = 0;
        for ($dia = $a->copy()->startOfDay(), $i = 0; $dia->lessThanOrEqualTo($b) && $i < 3660; $dia->addDay(), $i++) {
            if (! self::ehDiaUtil($dia)) {
                continue;
            }
            [$abre, $fecha] = self::expediente($dia);
            $ini = $a->greaterThan($abre) ? $a : $abre;
            $fim = $b->lessThan($fecha) ? $b : $fecha;
            if ($fim->greaterThan($ini)) {
                $total += (int) $ini->diffInMinutes($fim, true);
            }
        }

        return $total;
    }

    /** Estados em que o cronômetro fica parado. */
    public static function pausado(?StatusChamado $status): bool
    {
        return $status !== null && in_array($status, [StatusChamado::AguardandoFuncionario, StatusChamado::Resolvido], true);
    }

    /** Recalcula os prazos a partir da abertura, da prioridade e das pausas já acumuladas. */
    public static function calcularPrazos(Chamado $chamado): void
    {
        $prazo = PrazoSla::para($chamado->prioridade ?? Prioridade::Normal);
        if (! $prazo) {
            return;
        }
        $abertura = $chamado->created_at ?? now();
        $pausa = (int) $chamado->sla_pausa_min;

        $chamado->primeira_resposta_ate = self::somar($abertura, $prazo->primeira_resposta_min + $pausa);
        $chamado->solucao_ate = self::somar($abertura, $prazo->solucao_min + $pausa);
    }

    /**
     * Chamado pelo modelo antes de salvar: ajusta prazos ao abrir, ao mudar a
     * prioridade e ao entrar/sair de pausa.
     */
    public static function aoSalvar(Chamado $chamado): void
    {
        if (! $chamado->exists) {
            if (! $chamado->solucao_ate) {
                self::calcularPrazos($chamado);
            }
            if (self::pausado($chamado->status)) {
                $chamado->sla_pausado_desde ??= now();
            }

            return;
        }

        if ($chamado->isDirty('status')) {
            $antes = $chamado->getOriginal('status');
            $antes = $antes instanceof StatusChamado ? $antes : StatusChamado::tryFrom((string) $antes);
            $agora = $chamado->status;
            $estavaPausado = $antes && self::pausado($antes);

            if (! $estavaPausado && self::pausado($agora)) {
                $chamado->sla_pausado_desde = now();
            } elseif ($estavaPausado && ! self::pausado($agora)) {
                self::encerrarPausa($chamado);
            }
        }

        if ($chamado->isDirty('prioridade') && $chamado->solucao_ate) {
            self::calcularPrazos($chamado);
        }
    }

    private static function encerrarPausa(Chamado $chamado): void
    {
        if (! $chamado->sla_pausado_desde) {
            return;
        }
        $pausa = self::minutosEntre($chamado->sla_pausado_desde, now());
        $chamado->sla_pausa_min = (int) $chamado->sla_pausa_min + $pausa;
        $chamado->sla_pausado_desde = null;
        if ($chamado->solucao_ate) {
            $chamado->solucao_ate = self::somar($chamado->solucao_ate, $pausa);
        }
        if ($chamado->primeira_resposta_ate && ! $chamado->primeira_resposta_em) {
            $chamado->primeira_resposta_ate = self::somar($chamado->primeira_resposta_ate, $pausa);
        }
    }

    /** Porcentagem do prazo de solução já consumida (0–100+). */
    public static function consumido(Chamado $chamado): ?int
    {
        $prazo = PrazoSla::para($chamado->prioridade);
        if (! $prazo || ! $chamado->solucao_ate || $prazo->solucao_min === 0) {
            return null;
        }
        $ate = $chamado->sla_pausado_desde ?? now();
        $gasto = self::minutosEntre($chamado->created_at, $ate) - (int) $chamado->sla_pausa_min;

        return (int) round(max(0, $gasto) * 100 / $prazo->solucao_min);
    }

    /** "30 min", "4 horas", "1 dia útil", "3 dias úteis". */
    public static function descrever(int $minutos): string
    {
        $porDia = max(1, self::minutosEntreHorario());
        if ($minutos >= $porDia && $minutos % $porDia === 0) {
            $dias = intdiv($minutos, $porDia);

            return $dias === 1 ? '1 dia útil' : "$dias dias úteis";
        }
        if ($minutos >= 60 && $minutos % 60 === 0) {
            $h = intdiv($minutos, 60);

            return $h === 1 ? '1 hora' : "$h horas";
        }
        if ($minutos > 60) {
            return intdiv($minutos, 60).'h'.str_pad((string) ($minutos % 60), 2, '0', STR_PAD_LEFT);
        }

        return "$minutos min";
    }

    /** Minutos de um dia de atendimento (ex.: 9h–17h = 480). */
    public static function minutosEntreHorario(): int
    {
        [$abre, $fecha] = self::expediente(Carbon::today());

        return max(0, (int) $abre->diffInMinutes($fecha, true));
    }
}
