<?php

namespace App\Support;

use App\Models\Anexo;
use App\Models\Chamado;
use App\Models\Mensagem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Anexos dos chamados: prints e PDFs guardados no disco privado (volume
 * "arquivos"), com nome aleatório. Só abre quem pode ver o chamado.
 */
class Anexos
{
    public const MAX_KB = 10240;

    public const MAX_ARQUIVOS = 5;

    public const EXTENSOES = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'];

    /** Regras de validação para uma lista de anexos (propriedade Livewire). */
    public static function regras(): array
    {
        return [
            'array', 'max:'.self::MAX_ARQUIVOS,
        ];
    }

    public static function regrasDoArquivo(): array
    {
        return ['file', 'mimes:'.implode(',', self::EXTENSOES), 'max:'.self::MAX_KB];
    }

    public static function mensagens(): array
    {
        return [
            '*.max' => 'Cada arquivo pode ter no máximo 10 MB.',
            '*.mimes' => 'Só imagens (PNG, JPG, GIF, WebP) e PDF.',
        ];
    }

    /** @param  iterable<UploadedFile>  $arquivos */
    public static function guardar(iterable $arquivos, Chamado $chamado, User $quem, ?Mensagem $mensagem = null): void
    {
        foreach ($arquivos as $arquivo) {
            $extensao = Str::lower($arquivo->extension() ?: $arquivo->getClientOriginalExtension());
            $caminho = $arquivo->storeAs(
                'anexos/'.$chamado->created_at->format('Y').'/'.$chamado->id,
                Str::uuid().'.'.$extensao,
                'local',
            );

            Anexo::create([
                'chamado_id' => $chamado->id,
                'mensagem_id' => $mensagem?->id,
                'enviado_por_id' => $quem->id,
                'nome_original' => Str::limit(self::nomeSeguro($arquivo->getClientOriginalName()), 250, ''),
                'caminho' => $caminho,
                'tipo_mime' => $arquivo->getMimeType() ?: 'application/octet-stream',
                'tamanho' => $arquivo->getSize(),
            ]);
        }
    }

    private static function nomeSeguro(string $nome): string
    {
        $nome = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', $nome) ?: 'arquivo';

        return trim($nome) ?: 'arquivo';
    }

    public static function tamanhoLegivel(int $bytes): string
    {
        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : max(1, (int) round($bytes / 1024)).' KB';
    }
}
