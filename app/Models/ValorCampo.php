<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ValorCampo extends Model
{
    protected $table = 'valores_campos';

    public $timestamps = false;

    protected $fillable = ['chamado_id', 'campo_personalizado_id', 'valor'];

    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    public function campo(): BelongsTo
    {
        return $this->belongsTo(CampoPersonalizado::class, 'campo_personalizado_id');
    }
}
