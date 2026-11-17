<?php

namespace App\Support;

use App\Models\Artigo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Procura na base de conhecimento artigos públicos parecidos com o que a pessoa
 * está digitando. No MariaDB usa o índice FULLTEXT; nos testes (SQLite), LIKE.
 */
class BuscaArtigos
{
    /** @return Collection<int, Artigo> */
    public static function sugerir(string $texto, ?int $tipoId = null, array $excluir = [], int $limite = 1, bool $incluirInternos = false): Collection
    {
        $palavras = self::palavras($texto);
        if ($palavras->isEmpty()) {
            return collect();
        }

        $consulta = $incluirInternos
            ? Artigo::query()->where('situacao', \App\Enums\SituacaoArtigo::Publicado)
            : Artigo::query()->publicosPublicados();
        $consulta->whereNotIn('id', $excluir);

        if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            // Modo booleano com prefixo: "impress*" acha "impressora" e "impressão".
            $termos = $palavras->map(fn ($p) => $p.'*')->implode(' ');
            $consulta->whereFullText(['titulo', 'conteudo', 'palavras_chave'], $termos, ['mode' => 'boolean'])
                ->orderByRaw('MATCH(titulo, conteudo, palavras_chave) AGAINST (? IN BOOLEAN MODE) DESC', [$termos]);
        } else {
            $consulta->where(function ($q) use ($palavras) {
                foreach ($palavras as $p) {
                    $q->orWhere('titulo', 'like', "%$p%")->orWhere('conteudo', 'like', "%$p%")->orWhere('palavras_chave', 'like', "%$p%");
                }
            });
        }

        if ($tipoId) {
            // Artigos do mesmo tipo de problema vêm primeiro.
            $consulta->orderByRaw('CASE WHEN tipo_chamado_id = ? THEN 0 ELSE 1 END', [$tipoId]);
        }

        return $consulta->orderByDesc('visualizacoes')->limit($limite)->get();
    }

    /** Palavras com 3+ letras, sem repetição e sem palavras comuns. */
    public static function palavras(string $texto): Collection
    {
        $comuns = ['não', 'nao', 'com', 'que', 'para', 'por', 'uma', 'meu', 'minha', 'está', 'esta', 'tem', 'sem', 'dos', 'das', 'como', 'mais', 'ele', 'ela'];

        return collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($texto)))
            ->filter(fn ($p) => mb_strlen($p) >= 3 && ! in_array($p, $comuns, true))
            ->unique()
            ->take(8)
            ->values();
    }
}
