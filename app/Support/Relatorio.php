<?php

namespace App\Support;

use App\Models\Artigo;
use App\Models\Chamado;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Números dos relatórios de um período (últimos 7, 30 ou 90 dias). Tempos em
 * minutos de horário de atendimento, descontadas as pausas do SLA.
 */
class Relatorio
{
    public const PERIODOS = [7, 30, 90];

    public readonly Carbon $inicio;

    public readonly Carbon $fim;

    public function __construct(public readonly int $dias = 30)
    {
        $this->fim = now();
        $this->inicio = now()->subDays($dias - 1)->startOfDay();
    }

    /** Chamados abertos no período. */
    public function abertos(): Collection
    {
        return Chamado::whereBetween('created_at', [$this->inicio, $this->fim])
            ->with(['setor', 'tipoChamado', 'solicitante', 'atendente'])->orderBy('created_at')->get();
    }

    /** Chamados resolvidos no período (abertos antes ou dentro dele). */
    public function resolvidos(): Collection
    {
        return Chamado::whereBetween('resolvido_em', [$this->inicio, $this->fim])->with('atendente')->get();
    }

    public static function minutosAtePrimeiraResposta(Chamado $c): ?int
    {
        return $c->primeira_resposta_em ? Sla::minutosEntre($c->created_at, $c->primeira_resposta_em) : null;
    }

    public static function minutosAteSolucao(Chamado $c): ?int
    {
        return $c->resolvido_em ? max(0, Sla::minutosEntre($c->created_at, $c->resolvido_em) - (int) $c->sla_pausa_min) : null;
    }

    public static function noPrazo(Chamado $c): ?bool
    {
        return $c->resolvido_em && $c->solucao_ate ? $c->resolvido_em->lessThanOrEqualTo($c->solucao_ate) : null;
    }

    /** Resumo do período: os cinco números do topo. */
    public function resumo(): array
    {
        $abertos = $this->abertos();
        $resolvidos = $this->resolvidos();

        return [
            'abertos' => $abertos->count(),
            'resolvidos' => $resolvidos->count(),
            'primeiraResposta' => self::media($abertos->map(fn ($c) => self::minutosAtePrimeiraResposta($c))),
            'solucao' => self::media($resolvidos->map(fn ($c) => self::minutosAteSolucao($c))),
            'noPrazo' => self::porcentagem($resolvidos->map(fn ($c) => self::noPrazo($c))),
        ];
    }

    /** Chamados abertos por dia (7 dias) ou por semana (30 e 90 dias). */
    public function porPeriodo(): array
    {
        $datas = $this->abertos()->pluck('created_at');
        $grupos = [];
        if ($this->dias <= 7) {
            for ($d = $this->inicio->copy(); $d->lessThanOrEqualTo($this->fim); $d->addDay()) {
                $grupos[] = ['rotulo' => $d->translatedFormat('D d'), 'de' => $d->copy(), 'ate' => $d->copy()->endOfDay()];
            }
        } else {
            for ($d = $this->inicio->copy(); $d->lessThanOrEqualTo($this->fim); $d->addDays(7)) {
                $ate = $d->copy()->addDays(6)->endOfDay()->min($this->fim);
                $grupos[] = ['rotulo' => $d->format('d/m'), 'de' => $d->copy(), 'ate' => $ate];
            }
        }

        return array_map(fn ($g) => [
            'rotulo' => $g['rotulo'],
            'titulo' => $g['de']->format('d/m').($g['de']->isSameDay($g['ate']) ? '' : ' a '.$g['ate']->format('d/m')),
            'total' => $datas->filter(fn ($dt) => $dt->between($g['de'], $g['ate']))->count(),
        ], $grupos);
    }

    public function porSetor(int $limite = 6): Collection
    {
        return $this->abertos()->groupBy(fn ($c) => $c->setor?->sigla ?? '—')
            ->map(fn ($grupo, $sigla) => ['rotulo' => $sigla, 'nome' => $grupo->first()->setor?->nome, 'total' => $grupo->count()])
            ->sortByDesc('total')->take($limite)->values();
    }

    /** Desempenho de cada técnico nos chamados resolvidos no período. */
    public function porTecnico(): Collection
    {
        return $this->resolvidos()->filter(fn ($c) => $c->atendente)->groupBy('atendente_id')
            ->map(fn ($grupo) => [
                'nome' => $grupo->first()->atendente->nome,
                'resolvidos' => $grupo->count(),
                // Resolvidos que o próprio funcionário escolheu este técnico para atender.
                'escolhidos' => $grupo->filter(fn ($c) => $c->escolhido_pelo_solicitante)->count(),
                'primeiraResposta' => self::media($grupo->map(fn ($c) => self::minutosAtePrimeiraResposta($c))),
                'solucao' => self::media($grupo->map(fn ($c) => self::minutosAteSolucao($c))),
                'noPrazo' => self::porcentagem($grupo->map(fn ($c) => self::noPrazo($c))),
            ])->sortByDesc('resolvidos')->values();
    }

    public function base(): array
    {
        return [
            'total' => (int) Artigo::sum('resolveu_sem_chamado'),
            'maisUtil' => Artigo::where('resolveu_sem_chamado', '>', 0)->orderByDesc('resolveu_sem_chamado')->first(),
        ];
    }

    private static function media(Collection $valores): ?int
    {
        $v = $valores->filter(fn ($x) => $x !== null);

        return $v->isEmpty() ? null : (int) round($v->avg());
    }

    private static function porcentagem(Collection $sims): ?int
    {
        $v = $sims->filter(fn ($x) => $x !== null);

        return $v->isEmpty() ? null : (int) round($v->filter()->count() * 100 / $v->count());
    }

    /** "22 min", "2h40", "1 dia útil"... ou "—". */
    public static function tempo(?int $minutos): string
    {
        return $minutos === null ? '—' : Sla::descrever($minutos);
    }
}
