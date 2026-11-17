<?php

namespace App\Models;

use App\Enums\TipoCampo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Campo extra do formulário. Sem tipo de chamado, vale para todos. */
class CampoPersonalizado extends Model
{
    protected $table = 'campos_personalizados';

    protected $fillable = [
        'tipo_chamado_id', 'rotulo', 'chave', 'tipo', 'opcoes', 'ajuda', 'obrigatorio', 'ordem', 'ativo',
    ];

    protected $casts = [
        'tipo' => TipoCampo::class,
        'opcoes' => 'array',
        'obrigatorio' => 'boolean',
        'ativo' => 'boolean',
    ];

    /** Campos ativos que aparecem para um tipo de chamado (os gerais e os do tipo). */
    public function scopeParaTipo(Builder $query, ?int $tipoId): void
    {
        $query->where('ativo', true)
            ->where(fn ($q) => $q->whereNull('tipo_chamado_id')->when($tipoId, fn ($q) => $q->orWhere('tipo_chamado_id', $tipoId)))
            ->orderBy('ordem')->orderBy('id');
    }

    /** Regras de validação do valor digitado no portal. */
    public function regras(): array
    {
        $regras = [$this->obrigatorio ? 'required' : 'nullable'];

        return [...$regras, ...match ($this->tipo) {
            TipoCampo::Texto => ['string', 'max:255'],
            TipoCampo::TextoLongo => ['string', 'max:5000'],
            TipoCampo::Numero => ['numeric'],
            TipoCampo::Lista => [Rule::in($this->opcoes ?? [])],
            TipoCampo::Data => ['date'],
            TipoCampo::SimNao => [Rule::in(['sim', 'nao'])],
        }];
    }

    /** Valor como aparece nas telas. */
    public function formatar(?string $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return match ($this->tipo) {
            TipoCampo::SimNao => $valor === 'sim' ? 'Sim' : 'Não',
            TipoCampo::Data => Carbon::parse($valor)->format('d/m/Y'),
            default => $valor,
        };
    }

    public function tipoChamado(): BelongsTo
    {
        return $this->belongsTo(TipoChamado::class);
    }

    public function valores(): HasMany
    {
        return $this->hasMany(ValorCampo::class);
    }
}
