<?php

namespace Tests\Feature;

use App\Enums\AcaoEvento;
use App\Enums\StatusChamado;
use App\Enums\TipoMensagem;
use App\Livewire\Portal\AcompanharChamado;
use App\Livewire\Portal\MeusChamados;
use App\Models\Chamado;
use App\Models\EventoChamado;
use App\Models\Mensagem;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortalMeusChamadosTest extends TestCase
{
    use RefreshDatabase;

    private User $maria;

    private User $carlos;

    protected function setUp(): void
    {
        parent::setUp();
        $setor = Setor::create(['sigla' => 'CAF', 'nome' => 'Coordenadoria de Administração e Finanças']);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => $setor->id]);
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => $setor->id]);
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
            'impede_trabalho' => 'em_parte',
            'prioridade_sugerida' => 'alta',
            'prioridade' => 'alta',
            'status' => 'aberto',
            'origem' => 'portal',
            ...$dados,
        ]);
    }

    private function respostaDaTi(Chamado $chamado, string $corpo, string $tipo = 'resposta'): Mensagem
    {
        return Mensagem::create(['chamado_id' => $chamado->id, 'autor_id' => $this->carlos->id, 'tipo' => $tipo, 'corpo' => $corpo, 'origem' => 'painel']);
    }

    public function test_lista_so_os_chamados_da_pessoa_com_filtros_e_busca(): void
    {
        $impressora = $this->chamado();
        $aguardando = $this->chamado(['assunto' => 'Erro ao assinar no SEI', 'status' => 'aguardando_funcionario', 'atendente_id' => $this->carlos->id]);
        $resolvido = $this->chamado(['assunto' => 'Troca de mouse', 'status' => 'fechado', 'fechado_em' => now()]);
        $outro = Chamado::criarNumerado([...$impressora->only(['descricao', 'tipo_chamado_id', 'setor_id', 'impede_trabalho', 'prioridade', 'status', 'origem']),
            'assunto' => 'Chamado de outra pessoa', 'solicitante_id' => $this->carlos->id, 'aberto_por_id' => $this->carlos->id]);

        $this->actingAs($this->maria)->get('/meus-chamados')->assertOk()
            ->assertSee('Impressora do 2º andar não imprime')
            ->assertSee('Na fila, aguardando um técnico')
            ->assertDontSee('Chamado de outra pessoa');

        Livewire::actingAs($this->maria)->test(MeusChamados::class)
            ->set('filtro', 'aguardando')->assertSee('Erro ao assinar no SEI')->assertDontSee('Troca de mouse')
            ->set('filtro', 'resolvidos')->assertSee('Troca de mouse')->assertDontSee('Erro ao assinar no SEI')
            ->set('filtro', 'todos')->set('busca', '#'.$impressora->numero)->assertSee('Impressora do 2º andar')->assertDontSee('Troca de mouse');
    }

    public function test_nao_abre_chamado_de_outra_pessoa(): void
    {
        $chamado = $this->chamado();
        $joao = User::factory()->create(['setor_id' => $this->maria->setor_id]);

        $this->actingAs($joao)->get('/meus-chamados/'.$chamado->numero)->assertNotFound();
    }

    public function test_acompanhar_mostra_conversa_sem_notas_internas(): void
    {
        $chamado = $this->chamado(['status' => 'em_atendimento', 'atendente_id' => $this->carlos->id, 'atribuido_em' => now()]);
        EventoChamado::create(['chamado_id' => $chamado->id, 'usuario_id' => $this->carlos->id, 'acao' => AcaoEvento::Assumido]);
        $this->respostaDaTi($chamado, 'Já limpei a fila de impressão pelo servidor.');
        $this->respostaDaTi($chamado, 'NOTA SECRETA: toner acabando no estoque', 'nota_interna');

        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertOk()
            ->assertSee('Impressora do 2º andar não imprime')
            ->assertSee('Os documentos ficam parados na fila.')
            ->assertSee('Carlos Teixeira, da TI, assumiu o seu chamado')
            ->assertSee('Já limpei a fila de impressão pelo servidor.')
            ->assertDontSee('NOTA SECRETA')
            ->assertSee('Quem está atendendo');
    }

    public function test_responder_quando_a_ti_aguarda_devolve_o_chamado_para_a_ti(): void
    {
        $chamado = $this->chamado(['status' => 'aguardando_funcionario', 'atendente_id' => $this->carlos->id]);

        Livewire::actingAs($this->maria)->test(AcompanharChamado::class, ['chamado' => $chamado])
            ->set('resposta', 'Segue o print do erro.')
            ->call('responder')
            ->assertHasNoErrors()
            ->assertSet('resposta', '')
            ->assertSee('Segue o print do erro.');

        $chamado->refresh();
        $this->assertSame(StatusChamado::EmAtendimento, $chamado->status);
        $mensagem = $chamado->mensagens()->first();
        $this->assertSame(TipoMensagem::Resposta, $mensagem->tipo);
        $this->assertSame($this->maria->id, $mensagem->autor_id);
        $this->assertTrue($chamado->eventos()->where('acao', AcaoEvento::StatusAlterado)->exists());
    }

    public function test_encerrar_pelo_funcionario(): void
    {
        $chamado = $this->chamado(['status' => 'em_atendimento', 'atendente_id' => $this->carlos->id]);

        Livewire::actingAs($this->maria)->test(AcompanharChamado::class, ['chamado' => $chamado])
            ->call('encerrar')
            ->assertSee('Este chamado está encerrado')
            ->assertSee('Você encerrou o chamado');

        $chamado->refresh();
        $this->assertSame(StatusChamado::Fechado, $chamado->status);
        $this->assertNotNull($chamado->fechado_em);
    }

    public function test_nao_resolveu_reabre_chamado_resolvido(): void
    {
        $chamado = $this->chamado(['status' => 'resolvido', 'atendente_id' => $this->carlos->id, 'resolvido_em' => now()]);

        Livewire::actingAs($this->maria)->test(AcompanharChamado::class, ['chamado' => $chamado])
            ->assertSee('A TI marcou como resolvido')
            ->call('naoResolveu')
            ->assertSee('Você reabriu o chamado');

        $chamado->refresh();
        $this->assertSame(StatusChamado::EmAtendimento, $chamado->status);
        $this->assertNull($chamado->resolvido_em);
    }

    public function test_chamado_fechado_nao_aceita_resposta(): void
    {
        $chamado = $this->chamado(['status' => 'fechado', 'fechado_em' => now()]);

        Livewire::actingAs($this->maria)->test(AcompanharChamado::class, ['chamado' => $chamado])
            ->assertDontSee('Responder à TI')
            ->set('resposta', 'Oi?')
            ->call('responder')
            ->assertForbidden();

        $this->assertSame(0, $chamado->mensagens()->count());
    }
}
