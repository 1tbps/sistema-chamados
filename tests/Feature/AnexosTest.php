<?php

namespace Tests\Feature;

use App\Livewire\Painel\AtendimentoChamado;
use App\Livewire\Portal\AbrirChamado;
use App\Livewire\Portal\AcompanharChamado;
use App\Models\Anexo;
use App\Models\Chamado;
use App\Models\Configuracao;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AnexosTest extends TestCase
{
    use RefreshDatabase;

    private User $maria;

    private User $carlos;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
    }

    private function abrirCom(array $arquivos)
    {
        return Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->call('escolherTipo', TipoChamado::where('nome', 'Impressora')->value('id'))
            ->set('assunto', 'Impressora não imprime')->set('descricao', 'Segue o print da fila.')
            ->call('escolherImpede', 'nao')
            ->set('novos', $arquivos);
    }

    public function test_anexar_print_ao_abrir_e_abrir_o_arquivo(): void
    {
        $this->abrirCom([UploadedFile::fake()->image('fila-de-impressao.png', 200, 120)])
            ->assertCount('arquivos', 1)->assertSee('fila-de-impressao.png')
            ->call('enviar')->assertHasNoErrors();

        $anexo = Anexo::firstOrFail();
        $this->assertSame('fila-de-impressao.png', $anexo->nome_original);
        $this->assertNull($anexo->mensagem_id);
        Storage::disk('local')->assertExists($anexo->caminho);
        $this->assertStringNotContainsString('fila-de-impressao', $anexo->caminho); // nome aleatório no disco

        $chamado = Chamado::firstOrFail();
        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertSee('fila-de-impressao.png');
        $this->actingAs($this->carlos)->get('/painel/chamados/'.$chamado->numero)->assertSee('fila-de-impressao.png');

        $this->actingAs($this->maria)->get(route('anexo', $anexo))->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_tipos_e_tamanho(): void
    {
        $this->abrirCom([UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertHasErrors('novos.*');
        $this->abrirCom([UploadedFile::fake()->create('grande.pdf', 11000, 'application/pdf')])->assertHasErrors('novos.*');
        $this->abrirCom([UploadedFile::fake()->create('ok.pdf', 300, 'application/pdf')])->assertHasNoErrors()->assertCount('arquivos', 1);

        $seis = array_map(fn ($i) => UploadedFile::fake()->image("p$i.png"), range(1, 6));
        $this->abrirCom($seis)->assertCount('arquivos', 5);
    }

    public function test_quem_pode_abrir_cada_anexo(): void
    {
        $this->abrirCom([UploadedFile::fake()->image('print.png')])->call('enviar');
        $chamado = Chamado::firstOrFail();

        // Nota interna com anexo: só a TI abre.
        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $chamado])
            ->set('modo', 'nota')->set('texto', 'Log do servidor')->set('novos', [UploadedFile::fake()->create('log.pdf', 50, 'application/pdf')])
            ->call('enviar')->assertHasNoErrors();
        $daNota = Anexo::where('nome_original', 'log.pdf')->firstOrFail();
        $doChamado = Anexo::where('nome_original', 'print.png')->firstOrFail();

        $joao = User::factory()->create(['setor_id' => $this->maria->setor_id]);
        $this->actingAs($joao)->get(route('anexo', $doChamado))->assertNotFound();
        $this->actingAs($this->maria)->get(route('anexo', $daNota))->assertNotFound();
        $this->actingAs($this->carlos)->get(route('anexo', $daNota))->assertOk();
        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertDontSee('log.pdf');
    }

    public function test_anexo_na_resposta_do_funcionario(): void
    {
        $this->abrirCom([])->call('enviar');
        $chamado = Chamado::firstOrFail();

        Livewire::actingAs($this->maria)->test(AcompanharChamado::class, ['chamado' => $chamado])
            ->set('resposta', 'Segue o erro')->set('novos', [UploadedFile::fake()->image('erro.jpg')])
            ->call('responder')->assertHasNoErrors()->assertSet('arquivos', [])
            ->assertSee('erro.jpg');

        $this->assertNotNull(Anexo::firstWhere('nome_original', 'erro.jpg')->mensagem_id);
    }

    public function test_anexos_podem_ser_desligados_no_formulario(): void
    {
        Configuracao::definir('formulario.anexos', false);
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)->assertDontSee('Anexar print ou arquivo');
    }
}
