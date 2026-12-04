<?php

namespace Tests\Feature;

use App\Enums\AcaoEvento;
use App\Enums\Prioridade;
use App\Enums\StatusChamado;
use App\Enums\TipoMensagem;
use App\Livewire\Painel\AtendimentoChamado;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PainelAtendimentoTest extends TestCase
{
    use RefreshDatabase;

    private User $carlos;

    private User $paula;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $ti = Setor::where('sigla', 'NGTI')->value('id');
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => $ti]);
        $this->paula = User::factory()->tecnico()->create(['nome' => 'Paula Ramos', 'setor_id' => $ti]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    private function chamado(array $dados = []): Chamado
    {
        return Chamado::criarNumerado([
            'assunto' => 'Impressora do 2º andar não imprime',
            'descricao' => 'Os documentos ficam parados na fila.',
            'tipo_chamado_id' => TipoChamado::where('nome', 'Impressora')->value('id'),
            'solicitante_id' => $this->maria->id,
            'aberto_por_id' => $this->maria->id,
            'setor_id' => $this->maria->setor_id,
            'ramal' => '2041',
            'impede_trabalho' => 'em_parte',
            'prioridade_sugerida' => 'alta',
            'prioridade' => 'alta',
            'status' => 'aberto',
            'origem' => 'portal',
            ...$dados,
        ]);
    }

    private function tela(User $quem, Chamado $chamado)
    {
        return Livewire::actingAs($quem)->test(AtendimentoChamado::class, ['chamado' => $chamado]);
    }

    public function test_so_a_ti_abre_a_tela_do_chamado(): void
    {
        $chamado = $this->chamado();
        $this->actingAs($this->maria)->get('/painel/chamados/'.$chamado->numero)->assertForbidden();
        $this->actingAs($this->carlos)->get('/painel/chamados/'.$chamado->numero)->assertOk()
            ->assertSee('Impressora do 2º andar não imprime')
            ->assertSee('Os documentos ficam parados na fila.')
            ->assertSee('Ninguém está atendendo');
        $this->actingAs($this->carlos)->get('/painel/fila')->assertSee(route('painel.chamado', $chamado));
    }

    public function test_responder_assume_e_marca_primeira_resposta(): void
    {
        $chamado = $this->chamado();

        $this->tela($this->carlos, $chamado)
            ->set('texto', 'Já limpei a fila pelo servidor. Pode testar?')
            ->set('depois', 'aguardar')
            ->call('enviar')
            ->assertHasNoErrors()
            ->assertSet('texto', '')
            ->assertSee('Já limpei a fila pelo servidor.')
            ->assertSee('Chamado atribuído a Carlos Teixeira');

        $chamado->refresh();
        $this->assertSame($this->carlos->id, $chamado->atendente_id);
        $this->assertSame(StatusChamado::AguardandoFuncionario, $chamado->status);
        $this->assertNotNull($chamado->primeira_resposta_em);
        $this->assertSame(TipoMensagem::Resposta, $chamado->mensagens()->first()->tipo);

        // A Maria vê a resposta no portal.
        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertSee('Já limpei a fila pelo servidor.');
    }

    public function test_nota_interna_nao_aparece_para_o_funcionario_e_nao_assume(): void
    {
        $chamado = $this->chamado();

        $this->tela($this->carlos, $chamado)
            ->set('modo', 'nota')
            ->set('texto', 'Toner trocado há dois meses; ver driver.')
            ->call('enviar')
            ->assertSee('Nota interna · só a equipe de TI vê')
            ->assertSee('Toner trocado há dois meses');

        $chamado->refresh();
        $this->assertNull($chamado->atendente_id);
        $this->assertNull($chamado->primeira_resposta_em);
        $this->assertSame(TipoMensagem::NotaInterna, $chamado->mensagens()->first()->tipo);
        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertDontSee('Toner trocado');
    }

    public function test_transferir_e_mudar_prioridade_ficam_no_historico(): void
    {
        $chamado = $this->chamado(['status' => 'em_atendimento', 'atendente_id' => $this->carlos->id, 'atribuido_em' => now()]);

        $this->tela($this->carlos, $chamado)
            ->call('mudarPrioridade', 'urgente')
            ->assertSee('Prioridade alterada de Alta para Urgente')
            ->set('transferindo', true)
            ->set('transferirPara', $this->paula->id)
            ->call('transferir')
            ->assertHasNoErrors()
            ->assertSee('Transferido de Carlos Teixeira para Paula Ramos');

        $chamado->refresh();
        $this->assertSame(Prioridade::Urgente, $chamado->prioridade);
        $this->assertSame(Prioridade::Alta, $chamado->prioridade_sugerida);
        $this->tela($this->carlos, $chamado)->assertSee('Sugerida: Alta, porque a pessoa respondeu “Em parte”')->assertSee('alterada pela TI');
        $this->assertSame($this->paula->id, $chamado->atendente_id);
        $this->assertTrue($chamado->eventos()->where('acao', AcaoEvento::Transferido)->exists());
    }

    public function test_nao_transfere_para_funcionario(): void
    {
        $chamado = $this->chamado();

        $this->tela($this->carlos, $chamado)
            ->set('transferirPara', $this->maria->id)
            ->call('transferir')
            ->assertHasErrors('transferirPara');
        $this->assertNull($chamado->fresh()->atendente_id);
    }

    public function test_resolver_exige_solucao_e_a_pessoa_confirma_no_portal(): void
    {
        $chamado = $this->chamado(['status' => 'em_atendimento', 'atendente_id' => $this->carlos->id]);

        $this->tela($this->carlos, $chamado)
            ->set('resolvendo', true)
            ->call('resolver')->assertHasErrors('solucao')
            ->set('solucao', 'Driver reinstalado no servidor de impressão.')
            ->call('resolver')->assertHasNoErrors()
            ->assertSee('Solução registrada')
            ->assertSee('Reabrir');

        $chamado->refresh();
        $this->assertSame(StatusChamado::Resolvido, $chamado->status);
        $this->assertSame('Driver reinstalado no servidor de impressão.', $chamado->solucao);
        $this->assertNotNull($chamado->resolvido_em);
        // A solução só vai para a base pelo botão "Salvar esta solução na base", nunca sozinha.
        $this->assertSame(0, \App\Models\Artigo::count());

        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertSee('A TI marcou como resolvido');
    }

    public function test_reabrir_chamado_fechado(): void
    {
        $chamado = $this->chamado(['status' => 'fechado', 'atendente_id' => $this->carlos->id, 'fechado_em' => now()]);

        $this->tela($this->carlos, $chamado)
            ->assertSee('Chamado encerrado')
            ->call('reabrir')
            ->assertSee('Reaberto por Carlos Teixeira');

        $this->assertSame(StatusChamado::EmAtendimento, $chamado->fresh()->status);
    }

    public function test_mostra_quem_mais_esta_vendo(): void
    {
        $chamado = $this->chamado();

        $this->tela($this->paula, $chamado);
        $this->tela($this->carlos, $chamado)->assertSee('Paula Ramos também está vendo agora');
    }
}
