<?php

namespace App\Support;

use App\Enums\SituacaoArtigo;
use App\Enums\TipoMensagem;
use App\Enums\VisibilidadeArtigo;
use App\Livewire\Painel\BaseConhecimento;
use App\Models\Artigo;
use App\Models\Chamado;
use Illuminate\Support\Str;

/**
 * Todo chamado resolvido vira (ou atualiza) um artigo interno da base de
 * conhecimento, para que o procedimento fique disponível a toda a equipe da TI.
 * O artigo nasce publicado e "Interno TI" (o funcionário não vê); o coordenador
 * pode revisar, tornar público ou arquivar na tela da base.
 */
class SolucaoNaBase
{
    public static function registrar(Chamado $chamado, ?int $autorId = null): ?Artigo
    {
        $solucao = trim((string) $chamado->solucao);
        if ($solucao === '') {
            return null;
        }
        $autorId ??= $chamado->atendente_id;
        if (! $autorId) {
            return null;
        }
        $chamado->loadMissing(['tipoChamado', 'atendente']);

        $existente = Artigo::where('chamado_origem_id', $chamado->id)->first();
        if ($existente) {
            // Chamado reaberto e resolvido de novo: acrescenta o novo procedimento,
            // só em artigo interno (o público passa por revisão antes de mudar).
            if ($existente->visibilidade === VisibilidadeArtigo::Interno && ! str_contains($existente->conteudo, $solucao)) {
                $existente->conteudo .= "\n\n## Nova solução em ".now()->format('d/m/Y')
                    .($chamado->atendente ? ' ('.$chamado->atendente->nome.')' : '')."\n\n".$solucao;
                $existente->save();
            }

            return $existente;
        }

        $artigo = new Artigo([
            'titulo' => Str::limit($chamado->assunto, 200, ''),
            'conteudo' => self::conteudo($chamado, $solucao),
            'palavras_chave' => BaseConhecimento::normalizarPalavras((string) $chamado->tipoChamado?->nome),
            'visibilidade' => VisibilidadeArtigo::Interno,
            'situacao' => SituacaoArtigo::Publicado,
            'tipo_chamado_id' => $chamado->tipo_chamado_id,
            'autor_id' => $autorId,
            'chamado_origem_id' => $chamado->id,
            'publicado_em' => now(),
        ]);
        $artigo->slug = BaseConhecimento::slugUnico($artigo->titulo);
        $artigo->save();

        return $artigo;
    }

    /** Texto do artigo em Markdown: problema, procedimento e anotações da equipe. */
    private static function conteudo(Chamado $chamado, string $solucao): string
    {
        $partes = [
            "## Problema\n\n".Str::limit(trim((string) $chamado->descricao), 3000),
            "## Procedimento\n\n".$solucao,
        ];

        $notas = $chamado->mensagens()->with('autor')->where('tipo', TipoMensagem::NotaInterna)->oldest()->get();
        if ($notas->isNotEmpty()) {
            $partes[] = "## Anotações da equipe durante o atendimento\n\n".$notas
                ->map(fn ($n) => '- '.($n->autor?->nome ?? 'TI').' ('.$n->created_at->format('d/m/Y').'): '
                    .Str::limit(preg_replace('/\s+/', ' ', trim($n->corpo)), 1000))
                ->implode("\n");
        }

        $partes[] = '_Gerado automaticamente a partir do chamado #'.$chamado->numero
            .($chamado->atendente ? ', atendido por '.$chamado->atendente->nome : '').'._';

        return Str::limit(implode("\n\n", $partes), 19000);
    }
}
