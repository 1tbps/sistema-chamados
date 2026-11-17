<?php

namespace App\Support;

use App\Enums\StatusChamado;
use App\Models\Chamado;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Atendimentos parecidos": chamados já resolvidos, com solução registrada, que
 * falam do mesmo problema. No MariaDB usa o índice FULLTEXT (assunto, descricao, solucao).
 */
class BuscaParecidos
{
    /** @return Collection<int, Chamado> */
    public static function para(Chamado $chamado, int $limite = 3): Collection
    {
        $palavras = BuscaArtigos::palavras($chamado->assunto.' '.$chamado->descricao);
        if ($palavras->isEmpty()) {
            return collect();
        }

        $consulta = Chamado::query()
            ->whereKeyNot($chamado->id)
            ->whereIn('status', [StatusChamado::Resolvido, StatusChamado::Fechado])
            ->whereNotNull('solucao')
            ->with('atendente');

        if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            $termos = $palavras->map(fn ($p) => $p.'*')->implode(' ');
            $consulta->whereFullText(['assunto', 'descricao', 'solucao'], $termos, ['mode' => 'boolean'])
                ->orderByRaw('CASE WHEN tipo_chamado_id = ? THEN 0 ELSE 1 END', [$chamado->tipo_chamado_id])
                ->orderByRaw('MATCH(assunto, descricao, solucao) AGAINST (? IN BOOLEAN MODE) DESC', [$termos]);
        } else {
            $consulta->where(function ($q) use ($palavras) {
                foreach ($palavras as $p) {
                    $q->orWhere('assunto', 'like', "%$p%")->orWhere('descricao', 'like', "%$p%")->orWhere('solucao', 'like', "%$p%");
                }
            })->orderByRaw('CASE WHEN tipo_chamado_id = ? THEN 0 ELSE 1 END', [$chamado->tipo_chamado_id]);
        }

        return $consulta->latest('resolvido_em')->limit($limite)->get();
    }
}
