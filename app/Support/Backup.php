<?php

namespace App\Support;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Backup do sistema: banco de dados (mysqldump) + arquivos (anexos, logotipo e a
 * chave gerada pelo container), num .tar.gz por execução, na pasta de backups
 * (volume ./backups no docker compose). Guarda as últimas N cópias.
 */
class Backup
{
    public static function pasta(): string
    {
        return rtrim((string) config('chamados.backup.pasta'), '/');
    }

    /** Gera o backup e devolve o caminho do arquivo. */
    public static function gerar(): string
    {
        $pasta = self::pasta();
        if (! is_dir($pasta) && ! @mkdir($pasta, 0750, true)) {
            throw new RuntimeException("A pasta de backups ($pasta) não existe e não pôde ser criada.");
        }

        $nome = 'chamados-'.now()->format('Y-m-d-His');
        $tmp = sys_get_temp_dir().'/'.$nome;
        @mkdir($tmp, 0700, true);

        try {
            $db = config('database.connections.'.config('database.default'));
            $dump = Process::timeout(1800)->env(['MYSQL_PWD' => (string) ($db['password'] ?? '')])->run([
                'mysqldump', '--single-transaction', '--quick', '--routines', '--default-character-set=utf8mb4',
                '-h', (string) ($db['host'] ?? 'db'), '-P', (string) ($db['port'] ?? 3306), '-u', (string) ($db['username'] ?? ''),
                '--result-file='.$tmp.'/banco.sql', (string) ($db['database'] ?? ''),
            ]);
            if (! $dump->successful()) {
                throw new RuntimeException('Falha ao exportar o banco: '.trim($dump->errorOutput()));
            }

            file_put_contents($tmp.'/LEIA-ME.txt', implode("\n", [
                'Backup da Central de Chamados - '.now()->format('d/m/Y H:i'),
                'banco.sql: banco de dados (MariaDB)',
                'arquivos/: anexos dos chamados e logotipo (storage/app)',
                'Como restaurar: docs/backup.md no repositório.',
                '',
            ]));

            $destino = "$pasta/$nome.tar.gz";
            $tar = Process::timeout(1800)->run([
                'tar', '-czf', $destino,
                '-C', $tmp, 'banco.sql', 'LEIA-ME.txt',
                '-C', storage_path(), '--transform', 's,^app,arquivos,', 'app',
            ]);
            if (! $tar->successful()) {
                throw new RuntimeException('Falha ao compactar: '.trim($tar->errorOutput()));
            }
            @chmod($destino, 0640);

            return $destino;
        } finally {
            Process::run(['rm', '-rf', $tmp]);
        }
    }

    /** Apaga os backups mais antigos, mantendo os $manter mais recentes. Devolve os apagados. */
    public static function limpar(int $manter): array
    {
        $arquivos = glob(self::pasta().'/chamados-*.tar.gz') ?: [];
        rsort($arquivos); // o nome tem a data: ordem alfabética = cronológica
        $apagar = array_slice($arquivos, max(1, $manter));
        foreach ($apagar as $arquivo) {
            @unlink($arquivo);
        }

        return $apagar;
    }

    /** @return list<array{nome: string, tamanho: int, data: int}> */
    public static function listar(): array
    {
        $arquivos = glob(self::pasta().'/chamados-*.tar.gz') ?: [];
        rsort($arquivos);

        return array_map(fn ($a) => ['nome' => basename($a), 'tamanho' => (int) filesize($a), 'data' => (int) filemtime($a)], $arquivos);
    }
}
