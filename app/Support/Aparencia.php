<?php

namespace App\Support;

use App\Models\Configuracao;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Aparência do sistema definida em Configurações: nome, logotipo, cor principal,
 * tema padrão e mensagem de boas-vindas do portal.
 */
class Aparencia
{
    public const NOME_PADRAO = 'Central de Chamados';

    public const BOAS_VINDAS_PADRAO = 'Conte o que está acontecendo. Se a TI já tiver uma solução conhecida, ela aparece na hora.';

    /** Cores que o administrador pode escolher (a primeira é a padrão). */
    public const CORES = [
        '#1D4ED8' => 'Azul',
        '#0F766E' => 'Verde',
        '#6D28D9' => 'Roxo',
        '#B45309' => 'Laranja',
        '#BE123C' => 'Vermelho',
    ];

    private static function ler(string $chave, mixed $padrao): mixed
    {
        try {
            return Configuracao::valor($chave, $padrao) ?? $padrao;
        } catch (Throwable) {
            // Banco ainda sem tabelas (instalação nova): usa o padrão.
            return $padrao;
        }
    }

    public static function nome(): string
    {
        return (string) self::ler('aparencia.nome', self::NOME_PADRAO) ?: self::NOME_PADRAO;
    }

    public static function cor(): string
    {
        $cor = strtoupper((string) self::ler('aparencia.cor_principal', '#1D4ED8'));

        return array_key_exists($cor, self::CORES) ? $cor : '#1D4ED8';
    }

    /** Cor que a pessoa escolheu para a própria tela, ou a do sistema. */
    public static function corDe(?\App\Models\User $user): string
    {
        $cor = strtoupper((string) $user?->cor);

        return array_key_exists($cor, self::CORES) ? $cor : self::cor();
    }

    /** 'claro' ou 'escuro'. */
    public static function temaPadrao(): string
    {
        return self::ler('aparencia.tema_padrao', 'claro') === 'escuro' ? 'escuro' : 'claro';
    }

    public static function boasVindas(): string
    {
        return (string) self::ler('aparencia.boas_vindas', self::BOAS_VINDAS_PADRAO) ?: self::BOAS_VINDAS_PADRAO;
    }

    /** Caminho do logotipo no disco público, ou null para o ícone padrão. */
    public static function logo(): ?string
    {
        $caminho = self::ler('aparencia.logo', null);

        return is_string($caminho) && $caminho !== '' ? $caminho : null;
    }

    /** Imagem de marca d'água da tela de entrada, ou null para o desenho padrão. */
    public static function marcaDagua(): ?string
    {
        $caminho = self::ler('aparencia.marca_dagua', null);

        return is_string($caminho) && $caminho !== '' ? $caminho : null;
    }

    public static function marcaDaguaUrl(): ?string
    {
        $img = self::marcaDagua();

        return $img ? Storage::disk('public')->url($img).'?v='.substr(md5($img), 0, 8) : null;
    }

    public static function logoUrl(): ?string
    {
        $logo = self::logo();

        return $logo ? Storage::disk('public')->url($logo).'?v='.substr(md5($logo), 0, 8) : null;
    }

    /**
     * CSS que troca a cor principal: as telas usam a paleta "blue" do Tailwind,
     * então redefinimos esses tons a partir da cor escolhida.
     */
    public static function cssCor(?string $cor = null): string
    {
        $cor ??= self::cor();
        if ($cor === '#1D4ED8') {
            return '';
        }

        $mistura = fn (int $pct, string $com) => "color-mix(in oklab, $cor $pct%, $com)";
        $tons = [
            '50' => $mistura(8, 'white'), '100' => $mistura(16, 'white'), '200' => $mistura(30, 'white'),
            '300' => $mistura(55, 'white'), '400' => $mistura(75, 'white'), '500' => $mistura(90, 'white'),
            '600' => $mistura(92, 'black'), '700' => $cor, '800' => $mistura(82, 'black'),
            '900' => $mistura(60, 'black'), '950' => $mistura(35, 'black'),
        ];

        // Barra lateral do painel e painel da tela de login: um tom escuro da mesma cor
        // (com o azul padrão fica o marinho original, definido no app.css).
        $marinho = [
            'marinho' => "color-mix(in oklab, $cor 38%, #060b16)",
            'marinho-escuro' => "color-mix(in oklab, $cor 30%, #060b16)",
        ];

        return ':root{'.collect($tons)->map(fn ($v, $k) => "--color-blue-$k:$v")
            ->merge(collect($marinho)->map(fn ($v, $k) => "--color-$k:$v"))->implode(';').'}';
    }
}
