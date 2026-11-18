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
        return self::markdownParaHtml((string) $this->conteudo);
    }

    /**
     * Markdown para HTML seguro (sem HTML digitado). Endereços soltos viram links
     * (http://..., www....) e links para fora do sistema abrem em nova aba.
     */
    public static function markdownParaHtml(string $texto): string
    {
        return (string) \Illuminate\Support\Str::markdown(self::marcarEnderecos($texto), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'external_link' => [
                'internal_hosts' => array_values(array_filter([parse_url((string) config('app.url'), PHP_URL_HOST), request()->getHost()])),
                'open_in_new_window' => true,
                'nofollow' => '',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ], [new \League\CommonMark\Extension\ExternalLink\ExternalLinkExtension]);
    }

    /**
     * Transforma endereços soltos em links explícitos antes do Markdown. O
     * autolink padrão deixa de fora um "?" no fim ("…/login?"), que em vários
     * sistemas faz parte do endereço; aqui só ficam de fora . , ; : ! e o ")"
     * sem par. Trechos de código (`...`) e links já escritos ficam como estão.
     */
    private static function marcarEnderecos(string $texto): string
    {
        $partes = preg_split('/(`+[^`]*`+)/', $texto, -1, PREG_SPLIT_DELIM_CAPTURE);

        foreach ($partes as $i => $parte) {
            if ($i % 2 === 1) {
                continue; // código
            }
            $partes[$i] = preg_replace_callback(
                '~(?<![\w(<\[/@.-])(https?://|www\.)[^\s<>"\'`\[\]{}]+~i',
                function (array $m) {
                    $url = $m[0];
                    $sobra = '';
                    while ($url !== '' && (strpbrk(substr($url, -1), '.,;:!\'"') !== false
                        || (str_ends_with($url, ')') && substr_count($url, '(') < substr_count($url, ')')))) {
                        $sobra = substr($url, -1).$sobra;
                        $url = substr($url, 0, -1);
                    }
                    if (preg_match('~^(https?://|www\.)$~i', $url)) {
                        return $m[0];
                    }

                    return stripos($url, 'www.') === 0
                        ? '['.addcslashes($url, '\\_*[]`~').'](<http://'.$url.'>)'.$sobra
                        : '<'.$url.'>'.$sobra;
                },
                $parte,
            );
        }

        return implode('', $partes);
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
