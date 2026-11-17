<?php

namespace App\Models;

use App\Enums\Origem;
use App\Enums\TipoMensagem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Resposta ao funcionário ou nota interna da TI. */
class Mensagem extends Model
{
    protected $table = 'mensagens';

    protected $fillable = ['chamado_id', 'autor_id', 'tipo', 'corpo', 'origem'];

    /** Nova mensagem atualiza o "atualizado em" do chamado. */
    protected $touches = ['chamado'];

    protected $casts = [
        'tipo' => TipoMensagem::class,
        'origem' => Origem::class,
    ];

    /** Só o que o funcionário pode ver (sem notas internas). */
    public function scopeVisiveisAoFuncionario(Builder $query): void
    {
        $query->where('tipo', TipoMensagem::Resposta);
    }

    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    public function anexos(): HasMany
    {
        return $this->hasMany(Anexo::class);
    }
}
