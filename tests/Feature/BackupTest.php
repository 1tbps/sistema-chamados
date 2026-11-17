<?php

namespace Tests\Feature;

use App\Support\Backup;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class BackupTest extends TestCase
{
    private string $pasta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pasta = sys_get_temp_dir().'/backups-teste-'.uniqid();
        mkdir($this->pasta);
        config(['chamados.backup.pasta' => $this->pasta, 'chamados.backup.manter' => 3]);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->pasta.'/*') ?: []);
        @rmdir($this->pasta);
        parent::tearDown();
    }

    public function test_guarda_so_os_mais_recentes(): void
    {
        foreach (['2026-11-01-020000', '2026-11-02-020000', '2026-11-03-020000', '2026-11-04-020000', '2026-11-05-020000'] as $d) {
            touch("$this->pasta/chamados-$d.tar.gz");
        }
        touch("$this->pasta/outro-arquivo.txt");

        $apagados = Backup::limpar(3);

        $this->assertCount(2, $apagados);
        $this->assertSame(['chamados-2026-11-05-020000.tar.gz', 'chamados-2026-11-04-020000.tar.gz', 'chamados-2026-11-03-020000.tar.gz'],
            array_column(Backup::listar(), 'nome'));
        $this->assertFileExists("$this->pasta/outro-arquivo.txt"); // só mexe nos próprios backups
    }

    public function test_comando_gera_dump_e_compacta(): void
    {
        Process::fake(function ($processo) {
            $comando = implode(' ', (array) $processo->command);
            if (str_contains($comando, '-czf')) {
                touch($this->pasta.'/chamados-'.now()->format('Y-m-d-His').'.tar.gz');
            }

            return Process::result();
        });

        $this->artisan('chamados:backup')->assertSuccessful()->expectsOutputToContain('Backup criado');

        Process::assertRan(fn ($p) => str_contains(implode(' ', (array) $p->command), 'mysqldump') && str_contains(implode(' ', (array) $p->command), '--single-transaction'));
        Process::assertRan(fn ($p) => ($p->environment['MYSQL_PWD'] ?? null) !== null);
        Process::assertRan(fn ($p) => str_contains(implode(' ', (array) $p->command), '-czf'));
    }

    public function test_falha_no_banco_e_avisada(): void
    {
        Process::fake(fn ($processo) => str_contains(implode(' ', (array) $processo->command), 'mysqldump')
            ? Process::result(errorOutput: 'Access denied', exitCode: 2)
            : Process::result());

        $this->artisan('chamados:backup')->assertFailed()->expectsOutputToContain('Access denied');
    }
}
