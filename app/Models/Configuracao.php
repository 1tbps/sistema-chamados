<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Configuração geral em chave/valor (aparência, horário, domínios...). */
class Configuracao extends Model
{
    protected $table = 'configuracoes';

    protected $primaryKey = 'chave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['chave', 'valor'];

    protected $casts = ['valor' => 'json'];

    public static function valor(string $chave, mixed $padrao = null): mixed
    {
        $valor = Cache::rememberForever("configuracao.$chave", fn () => static::find($chave)?->valor);

        return $valor ?? $padrao;
    }

    public static function definir(string $chave, mixed $valor): void
    {
        static::updateOrCreate(['chave' => $chave], ['valor' => $valor]);
        Cache::forget("configuracao.$chave");
    }
}
