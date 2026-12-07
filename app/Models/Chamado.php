<?php

namespace App\Models;

use App\Enums\ImpedeTrabalho;
use App\Enums\Origem;
use App\Enums\Prioridade;
use App\Enums\StatusChamado;
use App\Enums\TipoMensagem;
use Database\Factories\ChamadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Chamado extends Model
{
    /** @use HasFactory<ChamadoFactory> */
    use HasFactory;

    protected $table = 'chamados';

    protected $fillable = [
        'numero', 'ano', 'sequencial', 'assunto', 'descricao', 'tipo_chamado_id', 'solicitante_id',
        'aberto_por_id', 'setor_id', 'ramal', 'equipamento', 'impede_trabalho', 'prioridade_sugerida',
        'prioridade', 'status', 'atendente_id', 'atribuido_em', 'escolhido_pelo_solicitante', 'origem', 'primeira_resposta_ate',
        'solucao_ate', 'primeira_resposta_em', 'sla_pausado_desde', 'resolvido_em', 'fechado_em',
        'solucao', 'mesclado_em_id', 'sla_pausa_min', 'ip_origem', 'maquina',
    ];

    protected static function booted(): void
    {
        // Prazos do SLA: calculados ao abrir e ajustados a cada mudança (App\Support\Sla).
        static::saving(fn (Chamado $chamado) => \App\Support\Sla::aoSalvar($chamado));
    }

    protected function casts(): array
    {
        return [
            'impede_trabalho' => ImpedeTrabalho::class,
            'prioridade_sugerida' => Prioridade::class,
            'prioridade' => Prioridade::class,
            'status' => StatusChamado::class,
            'origem' => Origem::class,
            'atribuido_em' => 'datetime',
            'escolhido_pelo_solicitante' => 'boolean',
            'primeira_resposta_ate' => 'datetime',
            'solucao_ate' => 'datetime',
            'primeira_resposta_em' => 'datetime',
            'sla_pausado_desde' => 'datetime',
            'resolvido_em' => 'datetime',
            'fechado_em' => 'datetime',
        ];
    }

    /**
     * Reserva o próximo número do ano ("2026-0157") e cria o chamado com ele.
     * A trava na última linha do ano impede dois chamados com o mesmo número.
     */
    public static function criarNumerado(array $atributos): self
    {
        return DB::transaction(function () use ($atributos) {
            $ano = (int) now()->format('Y');
            $ultimo = static::query()->where('ano', $ano)->lockForUpdate()->max('sequencial') ?? 0;
            $sequencial = $ultimo + 1;

            return static::create([
                ...$atributos,
                'ano' => $ano,
                'sequencial' => $sequencial,
                'numero' => sprintf('%d-%04d', $ano, $sequencial),
            ]);
        });
    }

    public function tipoChamado(): BelongsTo
    {
        return $this->belongsTo(TipoChamado::class);
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }

    public function abertoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aberto_por_id');
    }

    public function atendente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendente_id');
    }

    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class);
    }

    public function mescladoEm(): BelongsTo
    {
        return $this->belongsTo(Chamado::class, 'mesclado_em_id');
    }

    /** Chamados repetidos que foram juntados a este. */
    public function mesclados(): HasMany
    {
        return $this->hasMany(Chamado::class, 'mesclado_em_id');
    }

    public function mensagens(): HasMany
    {
        return $this->hasMany(Mensagem::class)->orderBy('created_at');
    }

    /** Última resposta visível ao funcionário (sem notas internas). */
    public function ultimaResposta(): HasOne
    {
        return $this->hasOne(Mensagem::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('tipo', TipoMensagem::Resposta));
    }

    /** Endereço do chamado no portal: /meus-chamados/2026-0157 */
    public function getRouteKeyName(): string
    {
        return 'numero';
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(EventoChamado::class)->orderBy('created_at');
    }

    public function anexos(): HasMany
    {
        return $this->hasMany(Anexo::class);
    }

    public function valoresCampos(): HasMany
    {
        return $this->hasMany(ValorCampo::class);
    }
}
