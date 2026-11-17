<?php

namespace App\Models;

use App\Enums\SituacaoArtigo;
use App\Enums\VisibilidadeArtigo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Artigo da base de conhecimento (público ou interno da TI). */
class Artigo extends Model
{
    protected $table = 'artigos';

    protected $fillable = [
        'titulo', 'slug', 'conteudo', 'palavras_chave', 'visibilidade', 'situacao', 'tipo_chamado_id', 'autor_id',
        'aprovado_por_id', 'chamado_origem_id', 'publicado_em', 'visualizacoes', 'resolveu_sem_chamado',
    ];

    protected $casts = [
        'visibilidade' => VisibilidadeArtigo::class,
        'situacao' => SituacaoArtigo::class,
        'publicado_em' => 'datetime',
    ];

    /** Artigos que qualquer funcionário pode ler. */
    public function scopePublicosPublicados(Builder $query): void
    {
        $query->where('situacao', SituacaoArtigo::Publicado)->where('visibilidade', VisibilidadeArtigo::Publico);
    }

    /** Conteúdo em Markdown convertido para HTML seguro (sem HTML digitado). */
    public function conteudoHtml(): string
    {
        return (string) \Illuminate\Support\Str::markdown($this->conteudo, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function tipoChamado(): BelongsTo
    {
        return $this->belongsTo(TipoChamado::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    public function aprovadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprovado_por_id');
    }

    public function chamadoOrigem(): BelongsTo
    {
        return $this->belongsTo(Chamado::class, 'chamado_origem_id');
    }
}
