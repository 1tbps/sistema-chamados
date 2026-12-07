<?php

namespace Tests\Feature;

use App\Enums\AcaoEvento;
use App\Enums\StatusChamado;
use App\Livewire\Painel\AtendimentoChamado;
use App\Livewire\Painel\Configuracoes\Pessoas;
use App\Livewire\Portal\AbrirChamado;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use App\Notifications\Aviso;
use App\Support\EscolhaDoTecnico;
use App\Support\Sla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** Funcionário escolhe o técnico ao abrir o chamado (docs/escolha-do-tecnico.md). */
class EscolhaDoTecnicoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $carlos;

    private User $paula;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        Sla::esquecer();
        // Segunda-feira, dentro do expediente.
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00', config('app.timezone')));
        $ti = Setor::where('sigla', 'NGTI')->value('id');
        $this->admin = User::factory()->administrador()->create(['nome' => 'Fernando', 'setor_id' => $ti]);
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => $ti]);
        $this->paula = User::factory()->tecnico()->create(['nome' => 'Paula Ramos', 'setor_id' => $ti]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Sla::esquecer();
        parent::tearDown();
    }

    private function formulario()
    {
        return Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->call('escolherTipo', TipoChamado::where('nome', 'Impressora')->value('id'))
            ->set('assunto', 'Impressora não imprime')->set('descricao', 'Documentos parados na fila.')
            ->call('escolherImpede', 'sim');
    }

    public function test_sem_escolher_vai_para_a_fila_como_antes(): void
    {
        Notification::fake();
        $this->formulario()->assertSee('Quem você prefere que atenda?')->assertSee('Carlos Teixeira')
            ->call('enviar')->assertHasNoErrors();

        $chamado = Chamado::latest('id')->first();
        $this->assertNull($chamado->atendente_id);
        $this->assertFalse($chamado->escolhido_pelo_solicitante);
        Notification::assertSentTo([$this->carlos, $this->paula], Aviso::class, fn ($a) => $a->tipo === 'chamado_aberto');
    }

    public function test_escolhendo_o_chamado_ja_vai_para_o_tecnico(): void
    {
        Notification::fake();
        $this->formulario()->call('escolherPreferido', (string) $this->carlos->id)
            ->assertSee('O chamado vai direto para essa pessoa')->call('enviar')->assertHasNoErrors();

        $chamado = Chamado::latest('id')->first();
        $this->assertSame($this->carlos->id, $chamado->atendente_id);
        $this->assertTrue($chamado->escolhido_pelo_solicitante);
        $this->assertSame(StatusChamado::Aberto, $chamado->status);
        $this->assertNotNull($chamado->atribuido_em);
        $this->assertTrue($chamado->eventos()->where('acao', AcaoEvento::Escolhido)->where('para', 'Carlos Teixeira')->exists());

        // O escolhido recebe o aviso dele; a equipe, o de chamado novo (sem duplicar para ele).
        Notification::assertSentTo($this->carlos, Aviso::class, fn ($a) => str_contains($a->titulo, 'você foi escolhido'));
        Notification::assertSentToTimes($this->carlos, Aviso::class, 1);
        Notification::assertSentTo($this->paula, Aviso::class, fn ($a) => $a->tipo === 'chamado_aberto' && ! str_contains($a->titulo, 'escolhido'));

        // Na tela de atendimento aparece a marca e o prazo para responder.
        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $chamado])
            ->assertSee('escolhido por quem abriu')->assertSee('volta para a fila geral');
    }

    public function test_nao_escolhe_quem_esta_fora_da_lista(): void
    {
        $this->paula->update(['ausente' => true]);
        $funcionario = User::factory()->create(['nome' => 'Outro Funcionário']);
        $desativado = User::factory()->tecnico()->create(['nome' => 'Técnico Desativado', 'situacao' => \App\Enums\SituacaoCadastro::Desativado]);
        $foraDaLista = User::factory()->tecnico()->create(['nome' => 'Fora Da Lista', 'aparece_na_escolha' => false]);

        $tela = $this->formulario()->assertSee('Carlos Teixeira')->assertDontSee('Paula Ramos')
            ->assertDontSee('Técnico Desativado')->assertDontSee('Fora Da Lista');
        foreach ([$this->paula, $funcionario, $desativado, $foraDaLista] as $pessoa) {
            $tela->set('preferidoId', (string) $pessoa->id)->call('enviar')->assertHasErrors('preferidoId');
        }
        $this->assertSame(0, Chamado::count());

        // A ausência com data de volta termina sozinha depois do dia.
        $this->paula->update(['ausente_ate' => today()->toDateString()]);
        $this->formulario()->assertDontSee('Paula Ramos');
        Carbon::setTestNow(now()->addDay());
        $this->assertFalse($this->paula->fresh()->estaAusente());
        $this->formulario()->assertSee('Paula Ramos');
    }

    public function test_recurso_desligado_esconde_o_campo_e_ignora_o_valor(): void
    {
        EscolhaDoTecnico::definir(false);
        $this->formulario()->assertDontSee('Quem você prefere que atenda?')
            ->set('preferidoId', (string) $this->carlos->id)->call('enviar')->assertHasNoErrors();

        $chamado = Chamado::latest('id')->first();
        $this->assertNull($chamado->atendente_id);
        $this->assertFalse($chamado->escolhido_pelo_solicitante);
    }

    public function test_sem_resposta_no_prazo_volta_para_a_fila(): void
    {
        $this->formulario()->call('escolherPreferido', (string) $this->carlos->id)->call('enviar');
        $chamado = Chamado::latest('id')->first();
        Notification::fake();

        // Dentro do prazo nada muda.
        Carbon::setTestNow($chamado->primeira_resposta_ate->copy()->subMinute());
        $this->artisan('chamados:verificar-sla')->assertSuccessful();
        $this->assertSame($this->carlos->id, $chamado->fresh()->atendente_id);

        Carbon::setTestNow($chamado->primeira_resposta_ate->copy()->addMinute());
        $this->artisan('chamados:verificar-sla')->assertSuccessful();
        $chamado->refresh();
        $this->assertNull($chamado->atendente_id);
        $this->assertSame(StatusChamado::Aberto, $chamado->status);
        $this->assertTrue($chamado->eventos()->where('acao', AcaoEvento::VoltouParaFila)->where('de', 'Carlos Teixeira')->exists());
        Notification::assertSentTo([$this->carlos, $this->paula, $this->admin], Aviso::class, fn ($a) => $a->tipo === 'voltou_para_fila');

        // Alguém assume depois: não volta de novo para a fila.
        $chamado->update(['atendente_id' => $this->paula->id, 'status' => StatusChamado::EmAtendimento]);
        $this->artisan('chamados:verificar-sla');
        $this->assertSame($this->paula->id, $chamado->fresh()->atendente_id);
    }

    public function test_com_resposta_ou_transferencia_fica_com_o_tecnico(): void
    {
        $this->formulario()->call('escolherPreferido', (string) $this->carlos->id)->call('enviar');
        $respondido = Chamado::latest('id')->first();
        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $respondido])
            ->set('modo', 'resposta')->set('texto', 'Já estou vendo.')->call('enviar');

        $this->formulario()->call('escolherPreferido', (string) $this->carlos->id)->call('enviar');
        $transferido = Chamado::latest('id')->first();
        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $transferido])
            ->set('transferirPara', $this->paula->id)->call('transferir');

        Carbon::setTestNow(now()->addDays(3));
        $this->artisan('chamados:verificar-sla');
        $this->assertSame($this->carlos->id, $respondido->fresh()->atendente_id);
        $this->assertSame($this->paula->id, $transferido->fresh()->atendente_id);
    }

    public function test_ausencia_e_lista_pelo_admin_e_pelo_tecnico(): void
    {
        // O técnico se marca ausente em Meus dados.
        $this->actingAs($this->carlos)->get('/meus-dados')->assertSee('Estou ausente');
        $this->actingAs($this->carlos)->post('/meus-dados', ['nome' => 'Carlos Teixeira', 'setor_id' => $this->carlos->setor_id, 'ausente' => '1', 'ausente_ate' => '2026-12-20'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($this->carlos->fresh()->estaAusente());
        $this->actingAs($this->carlos)->post('/meus-dados', ['nome' => 'Carlos Teixeira', 'setor_id' => $this->carlos->setor_id])->assertSessionHasNoErrors();
        $this->assertFalse($this->carlos->fresh()->estaAusente());
        // Funcionário não tem ausência.
        $this->actingAs($this->maria)->get('/meus-dados')->assertDontSee('Estou ausente');

        // O administrador tira da lista e marca ausência; e liga/desliga o recurso.
        Livewire::actingAs($this->admin)->test(Pessoas::class)->call('editar', $this->paula->id)
            ->set('editApareceNaEscolha', false)->set('editAusente', true)->set('editAusenteAte', '2026-12-01')
            ->call('salvarEdicao')->assertHasErrors('editAusenteAte')
            ->set('editAusenteAte', '')->call('salvarEdicao')->assertHasNoErrors();
        $this->paula->refresh();
        $this->assertFalse($this->paula->aparece_na_escolha);
        $this->assertTrue($this->paula->estaAusente());

        Livewire::actingAs($this->admin)->test(Pessoas::class)->assertSet('escolhaLigada', true)->set('escolhaLigada', false);
        $this->assertFalse(EscolhaDoTecnico::ligada());
    }
}
