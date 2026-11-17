<?php

namespace App\Support;

use App\Models\Configuracao;
use Illuminate\Support\Str;

/**
 * Domínios de e-mail que contam como conta corporativa (entram direto).
 * Ficam na configuração `login.dominios_corporativos`.
 */
class DominiosCorporativos
{
    public const CHAVE = 'login.dominios_corporativos';

    /** @return list<string> */
    public static function todos(): array
    {
        return array_values(array_map(
            fn ($d) => Str::lower(trim((string) $d)),
            (array) Configuracao::valor(self::CHAVE, []),
        ));
    }

    public static function contem(string $email): bool
    {
        $dominio = Str::lower(Str::afterLast($email, '@'));

        return $dominio !== '' && in_array($dominio, self::todos(), true);
    }

    public static function adicionar(string $dominio): void
    {
        $dominio = Str::lower(trim(ltrim($dominio, '@')));
        $lista = array_values(array_unique([...self::todos(), $dominio]));
        Configuracao::definir(self::CHAVE, $lista);
    }

    public static function remover(string $dominio): void
    {
        $dominio = Str::lower(trim($dominio));
        Configuracao::definir(self::CHAVE, array_values(array_diff(self::todos(), [$dominio])));
    }
}
